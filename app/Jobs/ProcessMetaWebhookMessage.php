<?php

namespace App\Jobs;

use App\Models\BotSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ReplyTemplate;
use App\Services\GeminiResponseParser;
use App\Services\MetaHandoverService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessMetaWebhookMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    /**
     * @param  array<int, array{url: string, name: string}>  $attachments
     */
    public function __construct(
        public string $senderPsid,
        public string $incomingText,
        public string $platform = 'messenger',
        public array $attachments = [],
    ) {}

    public function handle(MetaHandoverService $handoverService): void
    {
        $pageAccessToken = (string) config('services.meta.page_access_token', '');
        $graphVersion = (string) config('services.meta.graph_version', 'v21.0');

        // Honor "DELETE MY DATA" requests immediately regardless of kill-switch or human pause
        if ($this->incomingText !== '' && strcasecmp(trim($this->incomingText), 'DELETE MY DATA') === 0) {
            $this->handleDataDeletionRequest($pageAccessToken, $graphVersion);

            return;
        }

        $settings = BotSetting::current();

        $conversation = Conversation::firstOrCreate(
            ['sender_psid' => $this->senderPsid],
            [
                'platform' => $this->platform,
                'is_paused_for_human' => false,
            ]
        );

        // Always save the incoming user message so the live dashboard stays updated in realtime
        $conversation->messages()->create([
            'role' => 'user',
            'content' => $this->incomingText,
            'attachments' => ! empty($this->attachments) ? $this->attachments : null,
        ]);

        $conversation->touch();

        // Resolve customer profile before early return when missing so paused/disabled threads show real names
        $needsProfile = trim((string) $conversation->client_name) === '' && trim((string) $conversation->client_username) === '';
        $isAiSuppressed = ! $settings->is_enabled || $conversation->is_paused_for_human || $this->incomingText === '';

        if ($needsProfile || ! $isAiSuppressed) {
            $profile = $this->resolveCustomerProfile($this->senderPsid, $this->platform);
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
        } else {
            $customerName = 'there';
        }

        // Check global kill-switch, per-conversation human takeover pause, or image-only message
        if ($isAiSuppressed) {
            return;
        }

        // Fetch recent text messages chronologically, skipping Meta system/activity notices, and merge consecutive same-role turns for Gemini
        $recentMessages = $conversation->messages()
            ->where('content', '!=', '')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(20)
            ->get()
            ->reverse()
            ->reject(fn (Message $message) => Message::isSystemEvent($message->content, $message->attachments))
            ->values()
            ->map(fn (Message $message) => [
                'role' => $message->role,
                'content' => $message->content,
            ])
            ->all();

        $contents = GeminiResponseParser::mergeConsecutiveTurns($recentMessages, 10);

        $modelName = $settings->model_name ?: config('services.gemini.model', 'gemini-3.5-flash-lite');
        $geminiApiKey = config('services.gemini.api_key');

        $systemInstructionText = ReplyTemplate::appendActiveTemplatesToPrompt(
            (string) $settings->system_prompt,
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
            Log::error('Gemini API request failed in ProcessMetaWebhookMessage.', [
                'status' => $geminiResponse->status(),
                'body' => $geminiResponse->body(),
            ]);

            return;
        }

        $geminiPayload = is_array($geminiResponse->json()) ? $geminiResponse->json() : [];
        $rawReply = GeminiResponseParser::extractText($geminiPayload);

        if ($rawReply === '') {
            $reason = GeminiResponseParser::describeEmptyReason($geminiPayload);
            Log::warning('Gemini returned empty text in ProcessMetaWebhookMessage.', [
                'sender_psid' => $this->senderPsid,
                'model' => $modelName,
                'reason' => $reason,
            ]);

            if (GeminiResponseParser::isSafetyBlocked($geminiPayload)) {
                $rawReply = GeminiResponseParser::safetyFallbackHandoverReply($customerName);
            } else {
                return;
            }
        }

        $rawReply = ReplyTemplate::replaceNamePlaceholders($rawReply, $customerName);

        $handoverTriggered = str_contains($rawReply, '[HUMAN_HANDOVER_REQUIRED]');
        if ($handoverTriggered) {
            $conversation->update(['is_paused_for_human' => true]);
        }

        $conversation->messages()->create([
            'role' => 'model',
            'content' => $rawReply,
        ]);

        if ($pageAccessToken !== '' && $pageAccessToken !== 'your_meta_page_access_token_here') {
            $segments = ReplyTemplate::parseReplySegments($rawReply);
            $singleImageMap = ReplyTemplate::singleImageAssetMap();

            foreach ($segments as $segment) {
                if ($segment['type'] === 'text' && ! empty($segment['content'])) {
                    $this->sendTextToMeta($this->senderPsid, $segment['content'], $pageAccessToken, $graphVersion);
                } elseif (isset($singleImageMap[$segment['type']])) {
                    $this->sendImagesToMeta($this->senderPsid, [
                        public_path('images/packages/'.$singleImageMap[$segment['type']]['file']),
                    ], $pageAccessToken, $graphVersion);
                } elseif ($segment['type'] === 'package_images') {
                    $this->sendImagesToMeta($this->senderPsid, [
                        public_path('images/packages/perfume-bar.jpg'),
                        public_path('images/packages/home-spray-bar.jpg'),
                        public_path('images/packages/best-seller-scents.jpg'),
                        public_path('images/packages/bottle-showcase.jpg'),
                        public_path('images/packages/connect-with-us.jpg'),
                    ], $pageAccessToken, $graphVersion);
                }
            }

            if ($handoverTriggered) {
                $handoverService->handOffToHumanInbox($this->senderPsid);
            }
        }
    }

    protected function handleDataDeletionRequest(string $pageAccessToken, string $graphVersion): void
    {
        $conversations = Conversation::where('sender_psid', $this->senderPsid)->get();

        foreach ($conversations as $conversation) {
            $conversation->messages()->delete();
            $conversation->delete();
        }

        Cache::forget("meta_psid_profile:{$this->senderPsid}");
        Cache::forget("meta_psid_first_name:{$this->senderPsid}");

        if ($pageAccessToken !== '' && $pageAccessToken !== 'your_meta_page_access_token_here') {
            $this->sendTextToMeta(
                $this->senderPsid,
                'Your conversation history and profile data have been permanently deleted from áscents FRAGRANCE. If you message us again in the future, a fresh conversation will start. 🤍',
                $pageAccessToken,
                $graphVersion
            );
        }
    }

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

            return;
        }

        $sentMid = trim((string) data_get($metaResponse->json(), 'message_id', ''));
        if ($sentMid !== '') {
            Cache::put("meta_bot_sent_mid:{$sentMid}", true, now()->addMinutes(15));
        }
    }

    protected function sendImagesToMeta(string $senderPsid, array $imageFiles, string $pageAccessToken, string $graphVersion): void
    {
        foreach ($imageFiles as $filePath) {
            if (! is_file($filePath)) {
                continue;
            }

            $filename = basename($filePath);
            $attachmentCacheKey = "meta_package_attachment_id:{$this->platform}:{$filename}";
            $cachedAttachmentId = Cache::get($attachmentCacheKey);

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
                        $sentMid = trim((string) data_get($response->json(), 'message_id', ''));
                        if ($sentMid !== '') {
                            Cache::put("meta_bot_sent_mid:{$sentMid}", true, now()->addMinutes(15));
                        }

                        continue;
                    }
                }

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
                    $sentMid = trim((string) data_get($uploadResponse->json(), 'message_id', ''));
                    if ($sentMid !== '') {
                        Cache::put("meta_bot_sent_mid:{$sentMid}", true, now()->addMinutes(15));
                    }

                    $attachmentId = data_get($uploadResponse->json(), 'attachment_id');
                    if (! empty($attachmentId)) {
                        Cache::put($attachmentCacheKey, $attachmentId, now()->addDays(7));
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
}
