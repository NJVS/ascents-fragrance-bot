<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessMetaWebhookMessage;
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

                    // Ignore delivery receipts, read receipts, or echo messages
                    if (
                        isset($messaging['delivery']) ||
                        isset($messaging['read']) ||
                        ! empty($messaging['message']['is_echo']) ||
                        empty($messaging['message']['text'])
                    ) {
                        continue;
                    }

                    $senderPsid = (string) ($messaging['sender']['id'] ?? '');
                    $incomingText = trim((string) $messaging['message']['text']);

                    if ($senderPsid === '' || $incomingText === '') {
                        continue;
                    }

                    // Deduplicate Meta webhook retries by message.mid
                    $mid = trim((string) ($messaging['message']['mid'] ?? ''));
                    if ($mid !== '' && ! Cache::add("meta_webhook_mid:{$mid}", true, now()->addHours(24))) {
                        continue;
                    }

                    ProcessMetaWebhookMessage::dispatch($senderPsid, $incomingText, $platform);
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
     * Validate Meta's X-Hub-Signature-256 HMAC header using META_APP_SECRET.
     */
    protected function hasValidSignature(Request $request): bool
    {
        $appSecret = trim((string) config('services.meta.app_secret', ''));

        if ($appSecret === '' || $appSecret === 'your_meta_app_secret') {
            return true;
        }

        $signatureHeader = (string) $request->header('X-Hub-Signature-256', '');
        if (! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expectedSignature = 'sha256='.hash_hmac('sha256', (string) $request->getContent(), $appSecret);

        return hash_equals($expectedSignature, $signatureHeader);
    }
}
