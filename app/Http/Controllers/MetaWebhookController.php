<?php

namespace App\Http\Controllers;

use App\Models\BotSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ReplyTemplate;
use App\Services\GeminiResponseParser;
use App\Services\MetaHandoverService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MetaWebhookController extends Controller
{
    /**
     * Verify the Meta Webhook subscription (GET /api/webhook/meta).
     */
    public function verify(Request $request): Response
    {
        $hubMode = $request->query('hub_mode', $request->query('hub.mode'));
        $hubVerifyToken = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $hubChallenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $expectedToken = config('services.meta.verify_token');

        if ($hubMode === 'subscribe' && ! empty($expectedToken) && hash_equals((string) $expectedToken, (string) $hubVerifyToken)) {
            return response((string) $hubChallenge, 200)
                ->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Handle incoming Meta Messenger / Instagram DM webhook events (POST /api/webhook/meta).
     */
    public function handle(Request $request): Response
    {
        try {
            $messaging = $request->input('entry.0.messaging.0');

            if (! is_array($messaging)) {
                return response('EVENT_RECEIVED', 200);
            }

            // Ignore delivery receipts, read receipts, or echo messages
            if (
                isset($messaging['delivery']) ||
                isset($messaging['read']) ||
                ! empty($messaging['message']['is_echo']) ||
                empty($messaging['message']['text'])
            ) {
                return response('EVENT_RECEIVED', 200);
            }

            $senderPsid = (string) ($messaging['sender']['id'] ?? '');
            $incomingText = trim((string) $messaging['message']['text']);

            if ($senderPsid === '' || $incomingText === '') {
                return response('EVENT_RECEIVED', 200);
            }

            $platform = $request->input('object') === 'instagram' ? 'instagram' : 'messenger';

            $settings = BotSetting::current();

            $conversation = Conversation::firstOrCreate(
                ['sender_psid' => $senderPsid],
                [
                    'platform' => $platform,
                    'is_paused_for_human' => false,
                ]
            );

            // Check global kill-switch and per-conversation human takeover pause
            if (! $settings->is_enabled || $conversation->is_paused_for_human) {
                return response('EVENT_RECEIVED', 200);
            }

            // Save the incoming user message
            $conversation->messages()->create([
                'role' => 'user',
                'content' => $incomingText,
            ]);

            $conversation->touch();

            // Resolve customer profile (first_name, full name, username) from Meta Graph API (cached 24h)
            $profile = $this->resolveCustomerProfile($senderPsid, $platform);
            $customerName = $profile['first_name'];

            $profileUpdates = [];
            if ($profile['full_name'] !== '' && $conversation->client_name !== $profile['full_name']) {
                $profileUpdates['client_name'] = $profile['full_name'];
            }
            if ($profile['username'] !== '' && $conversation->client_username !== $profile['username']) {
                $profileUpdates['client_username'] = $profile['username'];
            }
            if (! empty($profileUpdates)) {
                $conversation->update($profileUpdates);
            }

            // Fetch the last 10 messages in chronological order for multi-turn Gemini context
            $contents = $conversation->messages()
                ->latest('id')
                ->take(10)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (Message $message) => [
                    'role' => $message->role,
                    'parts' => [
                        ['text' => $message->content],
                    ],
                ])
                ->all();

            $modelName = $settings->model_name ?: config('services.gemini.model', 'gemini-3.5-flash-lite');
            $geminiApiKey = config('services.gemini.api_key');

            // Prepend Today's Date and dynamically inject customer personalization + active reply_templates
            $promptWithDate = "Today's Date: ".now()->format('F j, Y')."\n\n".(string) $settings->system_prompt;
            $systemInstructionText = ReplyTemplate::appendActiveTemplatesToPrompt(
                $promptWithDate,
                $customerName
            );

            $geminiResponse = Http::timeout(20)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$geminiApiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $systemInstructionText],
                        ],
                    ],
                    'contents' => $contents,
                    'safetySettings' => GeminiResponseParser::defaultSafetySettings(),
                ]
            );

            if (! $geminiResponse->successful()) {
                Log::error('Gemini API request failed in MetaWebhookController.', [
                    'status' => $geminiResponse->status(),
                    'body' => $geminiResponse->body(),
                ]);

                return response('EVENT_RECEIVED', 200);
            }

            $geminiPayload = is_array($geminiResponse->json()) ? $geminiResponse->json() : [];
            $rawReply = GeminiResponseParser::extractText($geminiPayload);

            if ($rawReply === '') {
                $reason = GeminiResponseParser::describeEmptyReason($geminiPayload);
                Log::warning('Gemini returned empty text in MetaWebhookController.', [
                    'sender_psid' => $senderPsid,
                    'model' => $modelName,
                    'reason' => $reason,
                ]);

                if (GeminiResponseParser::isSafetyBlocked($geminiPayload)) {
                    $rawReply = GeminiResponseParser::safetyFallbackHandoverReply($customerName);
                } else {
                    return response('EVENT_RECEIVED', 200);
                }
            }

            // Ensure any literal {name} placeholder in the generated reply is also replaced
            $rawReply = ReplyTemplate::replaceNamePlaceholders($rawReply, $customerName);

            // Automatically pause AI if the handover marker was triggered by the model
            $handoverTriggered = str_contains($rawReply, '[HUMAN_HANDOVER_REQUIRED]');
            if ($handoverTriggered) {
                $conversation->update(['is_paused_for_human' => true]);
            }

            // Save the AI reply to the messages table
            $conversation->messages()->create([
                'role' => 'model',
                'content' => $rawReply,
            ]);

            // Send sequenced chat bubbles & images back to Meta Graph API v21.0
            $pageAccessToken = config('services.meta.page_access_token');
            $graphVersion = config('services.meta.graph_version', 'v21.0');

            if (! empty($pageAccessToken)) {
                $segments = ReplyTemplate::parseReplySegments($rawReply);
                $singleImageMap = ReplyTemplate::singleImageAssetMap();

                foreach ($segments as $segment) {
                    if ($segment['type'] === 'text' && ! empty($segment['content'])) {
                        $this->sendTextToMeta($senderPsid, $segment['content'], $pageAccessToken, $graphVersion);
                    } elseif (isset($singleImageMap[$segment['type']])) {
                        $this->sendImagesToMeta($senderPsid, [
                            public_path('images/packages/'.$singleImageMap[$segment['type']]['file']),
                        ], $pageAccessToken, $graphVersion);
                    } elseif ($segment['type'] === 'package_images') {
                        $this->sendImagesToMeta($senderPsid, [
                            public_path('images/packages/perfume-bar.jpg'),
                            public_path('images/packages/home-spray-bar.jpg'),
                            public_path('images/packages/best-seller-scents.jpg'),
                            public_path('images/packages/bottle-showcase.jpg'),
                            public_path('images/packages/connect-with-us.jpg'),
                        ], $pageAccessToken, $graphVersion);
                    }
                }

                // Pass thread control to native Meta Business Suite Inbox & attach "Human Takeover" label after sending reply
                if ($handoverTriggered) {
                    app(MetaHandoverService::class)->handOffToHumanInbox(
                        $senderPsid,
                        $platform,
                        'Human Takeover triggered by ascents AI'
                    );
                }
            }
        } catch (Throwable $e) {
            Log::error('Exception while handling Meta webhook.', [
                'message' => $e->getMessage(),
            ]);
        }

        return response('EVENT_RECEIVED', 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Send a text message to a recipient via Meta Graph API.
     */
    protected function sendTextToMeta(string $senderPsid, string $text, string $pageAccessToken, string $graphVersion): void
    {
        $metaResponse = Http::withToken($pageAccessToken)
            ->timeout(15)
            ->post("https://graph.facebook.com/{$graphVersion}/me/messages", [
                'recipient' => [
                    'id' => $senderPsid,
                ],
                'messaging_type' => 'RESPONSE',
                'message' => [
                    'text' => $text,
                ],
            ]);

        if (! $metaResponse->successful()) {
            Log::error('Meta Graph API send message failed.', [
                'status' => $metaResponse->status(),
                'body' => $metaResponse->body(),
            ]);
        }
    }

    /**
     * Send one or more official áscents FRAGRANCE poster images via Meta Graph API.
     */
    protected function sendImagesToMeta(string $senderPsid, array $imageFiles, string $pageAccessToken, string $graphVersion): void
    {
        foreach ($imageFiles as $filePath) {
            if (! is_file($filePath)) {
                continue;
            }

            $filename = basename($filePath);
            $cachedAttachmentId = Cache::get("meta_package_attachment_id:{$filename}");

            try {
                if (! empty($cachedAttachmentId)) {
                    $response = Http::withToken($pageAccessToken)
                        ->timeout(15)
                        ->post("https://graph.facebook.com/{$graphVersion}/me/messages", [
                            'recipient' => ['id' => $senderPsid],
                            'messaging_type' => 'RESPONSE',
                            'message' => [
                                'attachment' => [
                                    'type' => 'image',
                                    'payload' => [
                                        'attachment_id' => $cachedAttachmentId,
                                    ],
                                ],
                            ],
                        ]);

                    if ($response->successful()) {
                        continue;
                    }
                }

                // Upload local image directly to Meta Graph API and cache reusable attachment_id
                $uploadResponse = Http::withToken($pageAccessToken)
                    ->timeout(25)
                    ->attach('filedata', file_get_contents($filePath), $filename, ['Content-Type' => 'image/jpeg'])
                    ->post("https://graph.facebook.com/{$graphVersion}/me/messages", [
                        'recipient' => json_encode(['id' => $senderPsid]),
                        'messaging_type' => 'RESPONSE',
                        'message' => json_encode([
                            'attachment' => [
                                'type' => 'image',
                                'payload' => [
                                    'is_reusable' => true,
                                ],
                            ],
                        ]),
                    ]);

                if ($uploadResponse->successful()) {
                    $attachmentId = data_get($uploadResponse->json(), 'attachment_id');
                    if (! empty($attachmentId)) {
                        Cache::put("meta_package_attachment_id:{$filename}", $attachmentId, now()->addDays(7));
                    }
                } else {
                    Log::warning('Meta Graph API image upload failed.', [
                        'file' => $filename,
                        'status' => $uploadResponse->status(),
                        'body' => $uploadResponse->body(),
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('Error sending package image to Meta.', [
                    'file' => $filename,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Query Meta Graph API for the sender's profile and cache the PSID -> profile lookup for 24 hours.
     *
     * @return array{first_name: string, full_name: string, username: string}
     */
    protected function resolveCustomerProfile(string $senderPsid, string $platform = 'messenger'): array
    {
        $profileCacheKey = "meta_psid_profile:{$senderPsid}";
        $firstNameCacheKey = "meta_psid_first_name:{$senderPsid}";

        $cachedProfile = Cache::get($profileCacheKey);
        if (is_array($cachedProfile) && ! empty($cachedProfile['first_name'])) {
            return $cachedProfile;
        }

        $cachedFirstName = Cache::get($firstNameCacheKey);
        $fallback = [
            'first_name' => (is_string($cachedFirstName) && $cachedFirstName !== '') ? $cachedFirstName : 'there',
            'full_name' => '',
            'username' => '',
        ];

        $pageAccessToken = config('services.meta.page_access_token');
        $graphVersion = config('services.meta.graph_version', 'v21.0');

        if (empty($pageAccessToken) || $pageAccessToken === 'your_meta_page_access_token_here') {
            return $fallback;
        }

        try {
            $fields = $platform === 'instagram'
                ? 'name,username'
                : 'first_name,last_name';

            $profileResponse = Http::timeout(8)->get(
                "https://graph.facebook.com/{$graphVersion}/{$senderPsid}",
                [
                    'fields' => $fields,
                    'access_token' => $pageAccessToken,
                ]
            );

            if ($profileResponse->successful()) {
                $payload = $profileResponse->json();
                $firstName = trim((string) data_get($payload, 'first_name', ''));
                $lastName = trim((string) data_get($payload, 'last_name', ''));
                $fullName = trim((string) data_get($payload, 'name', ''));
                $username = ltrim(trim((string) data_get($payload, 'username', '')), '@');

                if ($fullName === '' && ($firstName !== '' || $lastName !== '')) {
                    $fullName = trim("{$firstName} {$lastName}");
                }

                if ($firstName === '' && $fullName !== '') {
                    $firstName = strtok($fullName, ' ') ?: '';
                }

                $resolved = [
                    'first_name' => $firstName !== '' ? $firstName : 'there',
                    'full_name' => $fullName,
                    'username' => $username,
                ];

                if ($firstName !== '') {
                    Cache::put($firstNameCacheKey, $firstName, now()->addHours(24));
                    Cache::put($profileCacheKey, $resolved, now()->addHours(24));
                }

                return $resolved;
            }
        } catch (Throwable $e) {
            Log::warning('Could not fetch sender profile from Meta Graph API.', [
                'sender_psid' => $senderPsid,
                'message' => $e->getMessage(),
            ]);
        }

        return $fallback;
    }

    /**
     * Backwards-compatible helper returning only the customer's first_name.
     */
    protected function resolveCustomerFirstName(string $senderPsid): string
    {
        return $this->resolveCustomerProfile($senderPsid)['first_name'];
    }
}
