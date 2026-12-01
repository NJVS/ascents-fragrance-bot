<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessMetaWebhookMessage;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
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
     * Verifies X-Hub-Signature-256, deduplicates by message.mid, and dispatches queued processing
     * so Meta receives an immediate 200 EVENT_RECEIVED response without timeouts or duplicate retries.
     */
    public function handle(Request $request): Response
    {
        if (! $this->hasValidSignature($request)) {
            Log::warning('Rejected Meta webhook request with invalid X-Hub-Signature-256.');

            return response('Invalid signature', 403)
                ->header('Content-Type', 'text/plain');
        }

        try {
            $platform = $request->input('object') === 'instagram' ? 'instagram' : 'messenger';
            $entries = $request->input('entry', []);

            if (! is_array($entries)) {
                return response('EVENT_RECEIVED', 200)
                    ->header('Content-Type', 'text/plain');
            }

            foreach ($entries as $entry) {
                $messagingEvents = data_get($entry, 'messaging', []);
                if (! is_array($messagingEvents)) {
                    continue;
                }

                foreach ($messagingEvents as $messaging) {
                    if (! is_array($messaging)) {
                        continue;
                    }

                    // Ignore delivery receipts and read receipts
                    if (isset($messaging['delivery']) || isset($messaging['read'])) {
                        continue;
                    }

                    $messagePayload = $messaging['message'] ?? null;
                    if (! is_array($messagePayload)) {
                        continue;
                    }

                    $incomingText = trim((string) ($messagePayload['text'] ?? ''));
                    $attachments = $this->extractImageAttachments($messagePayload);

                    if ($incomingText === '' && empty($attachments)) {
                        continue;
                    }

                    // Deduplicate Meta webhook retries by message.mid
                    $mid = trim((string) ($messagePayload['mid'] ?? ''));
                    if ($mid !== '' && ! Cache::add("meta_webhook_mid:{$mid}", true, now()->addHours(24))) {
                        continue;
                    }

                    // Record live Business Suite / Page echo messages without triggering Gemini
                    if (! empty($messagePayload['is_echo'])) {
                        $this->recordEchoMessage($messaging, $messagePayload, $incomingText, $attachments, $mid, $platform);

                        continue;
                    }

                    $senderPsid = trim((string) ($messaging['sender']['id'] ?? ''));
                    if ($senderPsid === '') {
                        continue;
                    }

                    ProcessMetaWebhookMessage::dispatch($senderPsid, $incomingText, $platform, $attachments);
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
     * Save a live Page echo (e.g. manual human reply or image sent from Meta Business Suite)
     * into the customer's thread without triggering an AI reply.
     *
     * @param  array<int, array{url: string, name: string}>  $attachments
     */
    protected function recordEchoMessage(
        array $messaging,
        array $messagePayload,
        string $text,
        array $attachments,
        string $mid,
        string $platform
    ): void {
        $recipientPsid = trim((string) ($messaging['recipient']['id'] ?? ''));
        if ($recipientPsid === '') {
            return;
        }

        // Skip echoes for messages sent by our own bot (already recorded in ProcessMetaWebhookMessage)
        if ($mid !== '' && Cache::has("meta_bot_sent_mid:{$mid}")) {
            return;
        }

        $configuredAppId = trim((string) config('services.meta.app_id', ''));
        $echoAppId = trim((string) ($messagePayload['app_id'] ?? ''));
        if ($configuredAppId !== '' && $echoAppId !== '' && $configuredAppId === $echoAppId) {
            return;
        }

        $conversation = Conversation::firstOrCreate(
            ['sender_psid' => $recipientPsid],
            [
                'platform' => $platform,
                'is_paused_for_human' => false,
            ]
        );

        $conversation->messages()->create([
            'role' => 'model',
            'content' => $text,
            'attachments' => ! empty($attachments) ? $attachments : null,
        ]);

        $conversation->touch();
    }

    /**
     * Extract image attachments from a Meta Webhook message payload.
     *
     * @return array<int, array{url: string, name: string}>
     */
    protected function extractImageAttachments(array $messagePayload): array
    {
        $items = $messagePayload['attachments'] ?? [];
        if (! is_array($items) || empty($items)) {
            return [];
        }

        $images = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (mb_strtolower((string) ($item['type'] ?? '')) !== 'image') {
                continue;
            }

            $url = trim((string) data_get($item, 'payload.url', ''));
            if ($url === '' || ! str_starts_with($url, 'http')) {
                continue;
            }

            $images[] = [
                'url' => $url,
                'name' => 'Image',
            ];
        }

        return $images;
    }

    /**
     * Validate Meta's X-Hub-Signature-256 HMAC header using META_APP_SECRET.
     */
    protected function hasValidSignature(Request $request): bool
    {
        $appSecret = trim((string) config('services.meta.app_secret', ''));

        if ($appSecret === '' || $appSecret === 'your_meta_app_secret') {
            return app()->environment('local', 'testing');
        }

        $signatureHeader = (string) $request->header('X-Hub-Signature-256', '');
        if (! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expectedSignature = 'sha256='.hash_hmac('sha256', (string) $request->getContent(), $appSecret);

        return hash_equals($expectedSignature, $signatureHeader);
    }
}
