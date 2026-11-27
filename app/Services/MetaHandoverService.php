<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MetaHandoverService
{
    /**
     * Transfer thread control to Meta Business Suite Inbox (Handover Protocol)
     * and attach the configured "Human Takeover" custom label when configured.
     *
     * @return array{thread_passed: bool, label_applied: bool}
     */
    public function handOffToHumanInbox(
        string $senderPsid,
        string $platform = 'messenger',
        string $reason = 'Human Takeover triggered by ascents AI'
    ): array {
        $result = [
            'thread_passed' => false,
            'label_applied' => false,
        ];

        $pageAccessToken = config('services.meta.page_access_token');
        if (empty($pageAccessToken) || $pageAccessToken === 'your_meta_page_access_token_here' || trim($senderPsid) === '') {
            return $result;
        }

        $graphVersion = config('services.meta.graph_version', 'v21.0');
        $targetAppId = $platform === 'instagram'
            ? (string) config('services.meta.ig_inbox_app_id', '1217981644879628')
            : (string) config('services.meta.fb_inbox_app_id', '263902037430900');

        // 1. Option B: Pass thread control to native Meta Business Suite / Page / IG Inbox
        try {
            $passResponse = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->post("https://graph.facebook.com/{$graphVersion}/me/pass_thread_control", [
                    'recipient' => ['id' => $senderPsid],
                    'target_app_id' => $targetAppId,
                    'metadata' => $reason,
                ]);

            if ($passResponse->successful()) {
                $result['thread_passed'] = true;
            } else {
                Log::warning('Meta Graph API pass_thread_control failed.', [
                    'sender_psid' => $senderPsid,
                    'platform' => $platform,
                    'target_app_id' => $targetAppId,
                    'status' => $passResponse->status(),
                    'body' => $passResponse->body(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Exception during Meta pass_thread_control.', [
                'sender_psid' => $senderPsid,
                'message' => $e->getMessage(),
            ]);
        }

        // 2. Also attach the "Human Takeover" custom label if configured
        $labelName = trim((string) config('services.meta.handover_label', 'Human Takeover'));
        if ($labelName !== '') {
            $labelId = $this->resolveCustomLabelId($labelName, $pageAccessToken, $graphVersion, true);
            if ($labelId !== null) {
                $result['label_applied'] = $this->assignLabelToUser($labelId, $senderPsid, $pageAccessToken, $graphVersion);
            }
        }

        return $result;
    }

    /**
     * Reclaim thread control back to the bot app and clear the "Human Takeover" custom label
     * when an admin resumes AI auto-replies from the dashboard.
     *
     * @return array{thread_taken: bool, label_removed: bool}
     */
    public function resumeAiControl(
        string $senderPsid,
        string $reason = 'AI auto-responder resumed from admin dashboard'
    ): array {
        $result = [
            'thread_taken' => false,
            'label_removed' => false,
        ];

        $pageAccessToken = config('services.meta.page_access_token');
        if (empty($pageAccessToken) || $pageAccessToken === 'your_meta_page_access_token_here' || trim($senderPsid) === '') {
            return $result;
        }

        $graphVersion = config('services.meta.graph_version', 'v21.0');

        try {
            $takeResponse = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->post("https://graph.facebook.com/{$graphVersion}/me/take_thread_control", [
                    'recipient' => ['id' => $senderPsid],
                    'metadata' => $reason,
                ]);

            if ($takeResponse->successful()) {
                $result['thread_taken'] = true;
            } else {
                Log::warning('Meta Graph API take_thread_control notice.', [
                    'sender_psid' => $senderPsid,
                    'status' => $takeResponse->status(),
                    'body' => $takeResponse->body(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Exception during Meta take_thread_control.', [
                'sender_psid' => $senderPsid,
                'message' => $e->getMessage(),
            ]);
        }

        $labelName = trim((string) config('services.meta.handover_label', 'Human Takeover'));
        if ($labelName !== '') {
            $labelId = $this->resolveCustomLabelId($labelName, $pageAccessToken, $graphVersion, false);
            if ($labelId !== null) {
                $result['label_removed'] = $this->removeLabelFromUser($labelId, $senderPsid, $pageAccessToken, $graphVersion);
            }
        }

        return $result;
    }

    protected function resolveCustomLabelId(
        string $labelName,
        string $pageAccessToken,
        string $graphVersion,
        bool $createIfMissing = true
    ): ?string {
        $cacheKey = 'meta_custom_label_id:'.md5(strtolower($labelName));
        $cachedId = Cache::get($cacheKey);
        if (is_string($cachedId) && $cachedId !== '') {
            return $cachedId;
        }

        try {
            $listResponse = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->get("https://graph.facebook.com/{$graphVersion}/me/custom_labels", [
                    'fields' => 'id,page_label_name',
                ]);

            if ($listResponse->successful()) {
                $labels = data_get($listResponse->json(), 'data', []);
                if (is_array($labels)) {
                    foreach ($labels as $label) {
                        $existingName = trim((string) ($label['page_label_name'] ?? $label['name'] ?? ''));
                        $existingId = (string) ($label['id'] ?? '');
                        if ($existingId !== '' && strcasecmp($existingName, $labelName) === 0) {
                            Cache::put($cacheKey, $existingId, now()->addHours(24));

                            return $existingId;
                        }
                    }
                }
            }

            if (! $createIfMissing) {
                return null;
            }

            $createResponse = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->post("https://graph.facebook.com/{$graphVersion}/me/custom_labels", [
                    'page_label_name' => $labelName,
                ]);

            if ($createResponse->successful()) {
                $createdId = (string) data_get($createResponse->json(), 'id', '');
                if ($createdId !== '') {
                    Cache::put($cacheKey, $createdId, now()->addHours(24));

                    return $createdId;
                }
            } else {
                Log::warning('Meta Graph API create custom label failed.', [
                    'label_name' => $labelName,
                    'status' => $createResponse->status(),
                    'body' => $createResponse->body(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Exception while resolving Meta custom label.', [
                'label_name' => $labelName,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    protected function assignLabelToUser(
        string $labelId,
        string $senderPsid,
        string $pageAccessToken,
        string $graphVersion
    ): bool {
        try {
            $response = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->post("https://graph.facebook.com/{$graphVersion}/{$labelId}/label", [
                    'user' => $senderPsid,
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning('Meta Graph API assign custom label failed.', [
                'label_id' => $labelId,
                'sender_psid' => $senderPsid,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Exception while assigning Meta custom label.', [
                'label_id' => $labelId,
                'sender_psid' => $senderPsid,
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    protected function removeLabelFromUser(
        string $labelId,
        string $senderPsid,
        string $pageAccessToken,
        string $graphVersion
    ): bool {
        try {
            $response = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->delete("https://graph.facebook.com/{$graphVersion}/{$labelId}/label", [
                    'user' => $senderPsid,
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning('Meta Graph API remove custom label notice.', [
                'label_id' => $labelId,
                'sender_psid' => $senderPsid,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Exception while removing Meta custom label.', [
                'label_id' => $labelId,
                'sender_psid' => $senderPsid,
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
