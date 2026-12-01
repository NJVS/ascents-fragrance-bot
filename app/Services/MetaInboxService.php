<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MetaInboxService
{
    /**
     * Sync latest 10 Messenger threads + available Instagram DM threads.
     *
     * @return array{count: int, next_url: ?string, notice: string}
     */
    public function syncLatestInbox(): array
    {
        $pageAccessToken = $this->pageAccessToken();
        $graphVersion = $this->graphVersion();

        if ($pageAccessToken === null) {
            return ['count' => 0, 'next_url' => null, 'notice' => 'META_PAGE_ACCESS_TOKEN is not configured yet.'];
        }

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);
            $url = "https://graph.facebook.com/{$graphVersion}/me/conversations";

            $batch = $this->fetchAndImportMetaPage($url, [
                'fields' => 'participants,updated_time,messages.limit(1){message,from,to,created_time,attachments{mime_type,name,image_data,file_url}}',
                'limit' => 10,
            ], $pageAccessToken, $pageId, 'messenger', 15);

            if ($batch['error'] !== null) {
                return ['count' => 0, 'next_url' => null, 'notice' => "Meta Sync notice: {$batch['error']}"];
            }

            $igLoaded = 0;
            try {
                $igLimit = Cache::has('meta_ig_dev_limit_1') ? 1 : 10;
                $igTimeout = $igLimit === 1 ? 12 : 6;

                try {
                    $igBatch = $this->fetchAndImportMetaPage($url, [
                        'platform' => 'instagram',
                        'fields' => 'participants,updated_time',
                        'limit' => $igLimit,
                    ], $pageAccessToken, $pageId, 'instagram', $igTimeout);
                } catch (Throwable $e) {
                    if ($igLimit > 1 && str_contains($e->getMessage(), 'timed out')) {
                        Cache::put('meta_ig_dev_limit_1', true, now()->addMinutes(30));
                        $igBatch = $this->fetchAndImportMetaPage($url, [
                            'platform' => 'instagram',
                            'fields' => 'participants,updated_time',
                            'limit' => 1,
                        ], $pageAccessToken, $pageId, 'instagram', 12);
                    } else {
                        throw $e;
                    }
                }

                if ($igBatch['error'] === null) {
                    $igLoaded = $igBatch['count'];
                }
            } catch (Throwable) {
                // Keep Messenger sync successful even if Instagram is unavailable
            }

            $totalLoaded = $batch['count'] + $igLoaded;

            if ($totalLoaded === 0) {
                return [
                    'count' => 0,
                    'next_url' => $batch['next_url'],
                    'notice' => 'No existing conversations were returned by Meta Graph API.',
                ];
            }

            $notice = $batch['next_url']
                ? "Loaded latest {$totalLoaded} conversation(s). Click Next to load 10 more."
                : "Loaded {$totalLoaded} conversation(s) from Meta Business Suite Inbox.";

            return ['count' => $totalLoaded, 'next_url' => $batch['next_url'], 'notice' => $notice];
        } catch (Throwable $e) {
            return ['count' => 0, 'next_url' => null, 'notice' => 'Meta Inbox sync failed: '.$e->getMessage()];
        }
    }

    /**
     * Fetch the next 10 conversations from a saved Meta pagination cursor.
     *
     * @return array{count: int, next_url: ?string, notice: ?string}
     */
    public function fetchNextInboxPage(string $nextUrl, string $platform = 'messenger'): array
    {
        $pageAccessToken = $this->pageAccessToken();
        $graphVersion = $this->graphVersion();

        if ($pageAccessToken === null) {
            return ['count' => 0, 'next_url' => $nextUrl, 'notice' => null];
        }

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);
            $timeoutSeconds = $platform === 'instagram' ? 20 : 15;
            $batch = $this->fetchAndImportMetaPage($nextUrl, [], $pageAccessToken, $pageId, $platform, $timeoutSeconds);

            if ($batch['error'] !== null) {
                return ['count' => 0, 'next_url' => $nextUrl, 'notice' => "Meta Sync notice: {$batch['error']}"];
            }

            return [
                'count' => $batch['count'],
                'next_url' => $batch['next_url'],
                'notice' => $batch['count'] > 0 ? "Loaded {$batch['count']} more conversation(s) from Meta Inbox." : null,
            ];
        } catch (Throwable $e) {
            return ['count' => 0, 'next_url' => $nextUrl, 'notice' => 'Could not load next 10 from Meta: '.$e->getMessage()];
        }
    }

    /**
     * Unified incremental search across Messenger and Instagram with a 10-minute participant cache.
     *
     * @return array{matched: int, next_url: ?string, notice: string}
     */
    public function searchInbox(string $term, ?string $continuationUrl = null): array
    {
        $pageAccessToken = $this->pageAccessToken();
        $graphVersion = $this->graphVersion();

        if ($pageAccessToken === null) {
            return ['matched' => 0, 'next_url' => null, 'notice' => 'META_PAGE_ACCESS_TOKEN is not configured yet.'];
        }

        $isContinuation = $continuationUrl !== null && $continuationUrl !== '';
        $needle = mb_strtolower(ltrim($term, '@'));
        $maxMatchesPerBatch = 10;
        $maxPagesPerClick = 2;

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);
            $matchedCount = 0;
            $importedIds = [];
            $messengerError = null;
            $nextMessengerCursor = null;

            $platforms = $isContinuation ? ['messenger'] : ['messenger', 'instagram'];

            foreach ($platforms as $platform) {
                $cacheKey = "meta_participant_index:{$platform}";

                /** @var array{entries: array<string, array{id: string, thread_id: string, name: string, username: string, updated_time: ?string}>, next_url: ?string} $cachedIndex */
                $cachedIndex = Cache::get($cacheKey, ['entries' => [], 'next_url' => null]);
                $cachedEntries = is_array($cachedIndex['entries'] ?? null) ? $cachedIndex['entries'] : [];

                if (! $isContinuation && ! empty($cachedEntries)) {
                    foreach ($cachedEntries as $entry) {
                        if ($matchedCount >= $maxMatchesPerBatch) {
                            break;
                        }

                        if (! isset($importedIds[$entry['id']]) && $this->participantMatchesNeedle($entry, $needle)) {
                            $this->hydrateMatchedSearchThread($entry, $platform, $pageAccessToken, $graphVersion, $pageId);
                            $importedIds[$entry['id']] = true;
                            $matchedCount++;
                        }
                    }
                }

                try {
                    $nextUrl = $isContinuation
                        ? (string) $continuationUrl
                        : (string) ($cachedIndex['next_url'] ?: (empty($cachedEntries) ? "https://graph.facebook.com/{$graphVersion}/me/conversations" : ''));

                    $isFirstFreshRequest = ! $isContinuation && empty($cachedEntries);
                    $pagesScannedThisClick = 0;
                    $platformMaxPages = $platform === 'instagram' ? 1 : $maxPagesPerClick;
                    $usedIgDevFallback = false;

                    while ($matchedCount < $maxMatchesPerBatch && $nextUrl !== '' && $pagesScannedThisClick < $platformMaxPages) {
                        if ($isFirstFreshRequest && $pagesScannedThisClick === 0) {
                            $igLimit = Cache::has('meta_ig_dev_limit_1') ? 1 : 25;
                            $params = [
                                'fields' => 'id,participants,updated_time',
                                'limit' => $platform === 'instagram' ? $igLimit : 100,
                            ];

                            if ($platform === 'instagram') {
                                $params['platform'] = 'instagram';
                            }

                            $timeoutSeconds = $platform === 'instagram' ? ($igLimit === 1 ? 12 : 6) : 12;

                            try {
                                $response = Http::withToken($pageAccessToken)->timeout($timeoutSeconds)->get($nextUrl, $params);
                            } catch (Throwable $e) {
                                if ($platform === 'instagram' && $igLimit > 1 && str_contains($e->getMessage(), 'timed out')) {
                                    Cache::put('meta_ig_dev_limit_1', true, now()->addMinutes(30));
                                    $params['limit'] = 1;
                                    $response = Http::withToken($pageAccessToken)->timeout(12)->get($nextUrl, $params);
                                    $usedIgDevFallback = true;
                                } else {
                                    throw $e;
                                }
                            }
                        } else {
                            $response = Http::withToken($pageAccessToken)->timeout(12)->get($nextUrl);
                        }

                        if (! $response->successful()) {
                            if ($platform === 'messenger' && $matchedCount === 0) {
                                $messengerError = data_get($response->json(), 'error.message', 'Unable to search Meta Inbox.');
                            }
                            break;
                        }

                        $payload = $response->json();
                        $threads = data_get($payload, 'data', []);
                        if (! is_array($threads) || empty($threads)) {
                            $nextUrl = '';
                            break;
                        }

                        foreach ($threads as $thread) {
                            $customer = $this->extractCustomerParticipant($thread, $pageId);
                            if (! $customer) {
                                continue;
                            }

                            $entry = [
                                'id' => $customer['id'],
                                'thread_id' => trim((string) ($thread['id'] ?? '')),
                                'name' => $customer['name'],
                                'username' => $customer['username'],
                                'updated_time' => $thread['updated_time'] ?? null,
                            ];

                            $cachedEntries[$entry['id']] = $entry;

                            if ($matchedCount < $maxMatchesPerBatch && ! isset($importedIds[$entry['id']]) && $this->participantMatchesNeedle($entry, $needle)) {
                                $this->hydrateMatchedSearchThread($entry, $platform, $pageAccessToken, $graphVersion, $pageId);
                                $importedIds[$entry['id']] = true;
                                $matchedCount++;
                            }
                        }

                        $pagesScannedThisClick++;
                        $nextUrl = ($usedIgDevFallback || ($platform === 'instagram' && Cache::has('meta_ig_dev_limit_1')))
                            ? ''
                            : trim((string) data_get($payload, 'paging.next', ''));
                    }

                    Cache::put($cacheKey, [
                        'entries' => $cachedEntries,
                        'next_url' => $nextUrl !== '' ? $nextUrl : null,
                    ], now()->addMinutes(10));

                    if ($platform === 'messenger') {
                        $nextMessengerCursor = $nextUrl !== '' ? $nextUrl : null;
                    }
                } catch (Throwable) {
                    // Keep search succeeding across available platforms if Instagram times out
                }
            }

            if ($messengerError !== null && $matchedCount === 0) {
                return ['matched' => 0, 'next_url' => null, 'notice' => "Meta Search notice: {$messengerError}"];
            }

            if ($matchedCount > 0) {
                $notice = $nextMessengerCursor
                    ? "Found {$matchedCount} matching conversation(s) for \"{$term}\". Click Next to search older threads."
                    : "Found {$matchedCount} matching conversation(s) for \"{$term}\".";
            } else {
                $notice = $nextMessengerCursor
                    ? "No matches for \"{$term}\" in this batch yet. Click Next to scan older threads."
                    : "No additional conversations matching \"{$term}\" were found in Meta Inbox.";
            }

            return ['matched' => $matchedCount, 'next_url' => $nextMessengerCursor, 'notice' => $notice];
        } catch (Throwable $e) {
            return ['matched' => 0, 'next_url' => null, 'notice' => 'Meta Inbox search failed: '.$e->getMessage()];
        }
    }

    /**
     * Lazy-load full message history and fresh image URLs for one conversation thread.
     */
    public function loadConversationThread(Conversation $conversation): ?string
    {
        $pageAccessToken = $this->pageAccessToken();
        $graphVersion = $this->graphVersion();

        if ($pageAccessToken === null) {
            return null;
        }

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);

            $queryParams = [
                'user_id' => $conversation->sender_psid,
                'fields' => 'participants,updated_time,messages.limit(25){message,from,to,created_time,attachments{mime_type,name,image_data,file_url}}',
            ];

            if ($conversation->platform === 'instagram') {
                $queryParams['platform'] = 'instagram';
            }

            $response = Http::withToken($pageAccessToken)
                ->timeout(20)
                ->get("https://graph.facebook.com/{$graphVersion}/me/conversations", $queryParams);

            if (! $response->successful()) {
                $errorMsg = data_get($response->json(), 'error.message', 'HTTP '.$response->status());

                return "Could not load latest messages from Meta: {$errorMsg}";
            }

            $thread = data_get($response->json(), 'data.0');
            if (! is_array($thread)) {
                return null;
            }

            $customer = $this->extractCustomerParticipant($thread, $pageId);
            if ($customer && $customer['name'] !== '' && $conversation->client_name !== $customer['name']) {
                $conversation->update(['client_name' => $customer['name']]);
            }

            $this->importRawMessages($conversation, data_get($thread, 'messages.data', []), $pageId);

            return null;
        } catch (Throwable $e) {
            return 'Could not load latest messages from Meta: '.$e->getMessage();
        }
    }

    /**
     * Refresh a single customer's name and username from Meta Graph API.
     */
    public function syncClientProfile(Conversation $conversation): string
    {
        $pageAccessToken = $this->pageAccessToken();
        $graphVersion = $this->graphVersion();

        if ($pageAccessToken === null) {
            return 'META_PAGE_ACCESS_TOKEN is not configured in .env yet.';
        }

        try {
            $fields = $conversation->platform === 'instagram' ? 'name,username' : 'first_name,last_name';

            $response = Http::timeout(8)->get(
                "https://graph.facebook.com/{$graphVersion}/{$conversation->sender_psid}",
                [
                    'fields' => $fields,
                    'access_token' => $pageAccessToken,
                ]
            );

            if (! $response->successful()) {
                $errorMessage = data_get($response->json(), 'error.message', 'Unable to fetch profile from Meta Graph API.');

                return "Graph API notice: {$errorMessage}";
            }

            $payload = $response->json();
            $fullName = trim((string) data_get($payload, 'name', ''));
            if ($fullName === '') {
                $fullName = trim(data_get($payload, 'first_name', '').' '.data_get($payload, 'last_name', ''));
            }
            $username = ltrim(trim((string) data_get($payload, 'username', '')), '@');

            $conversation->update([
                'client_name' => $fullName !== '' ? $fullName : $conversation->client_name,
                'client_username' => $username !== '' ? $username : $conversation->client_username,
            ]);

            return 'Client profile synced from Meta Graph API.';
        } catch (Throwable $e) {
            return 'Profile sync failed: '.$e->getMessage();
        }
    }

    protected function pageAccessToken(): ?string
    {
        $token = trim((string) config('services.meta.page_access_token', ''));

        return ($token === '' || $token === 'your_meta_page_access_token_here') ? null : $token;
    }

    protected function graphVersion(): string
    {
        return (string) config('services.meta.graph_version', 'v21.0');
    }

    protected function resolveMetaPageId(string $pageAccessToken, string $graphVersion): string
    {
        $cached = Cache::get('meta_connected_page_id');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        if (Cache::has('meta_connected_page_id_unavailable')) {
            return '';
        }

        $meResponse = Http::withToken($pageAccessToken)
            ->timeout(6)
            ->get("https://graph.facebook.com/{$graphVersion}/me", [
                'fields' => 'id',
            ]);

        $pageId = $meResponse->successful()
            ? trim((string) data_get($meResponse->json(), 'id', ''))
            : '';

        if ($pageId !== '') {
            Cache::put('meta_connected_page_id', $pageId, now()->addHours(24));
        } else {
            Cache::put('meta_connected_page_id_unavailable', true, now()->addMinutes(15));
        }

        return $pageId;
    }

    /**
     * @return array{count: int, next_url: ?string, error: ?string}
     */
    protected function fetchAndImportMetaPage(
        string $url,
        array $queryParams,
        string $pageAccessToken,
        string $pageId,
        string $platform = 'messenger',
        int $timeoutSeconds = 15
    ): array {
        $response = empty($queryParams)
            ? Http::withToken($pageAccessToken)->timeout($timeoutSeconds)->get($url)
            : Http::withToken($pageAccessToken)->timeout($timeoutSeconds)->get($url, $queryParams);

        if (! $response->successful()) {
            return [
                'count' => 0,
                'next_url' => null,
                'error' => (string) data_get($response->json(), 'error.message', 'Unable to fetch conversations from Meta Graph API.'),
            ];
        }

        $payload = $response->json();
        $threads = data_get($payload, 'data', []);
        $syncedCount = 0;

        if (is_array($threads)) {
            foreach ($threads as $thread) {
                $customer = $this->extractCustomerParticipant($thread, $pageId);
                if (! $customer) {
                    continue;
                }

                $conversation = $this->upsertMetaConversation(
                    $customer['id'],
                    $customer['name'],
                    $thread['updated_time'] ?? null,
                    $platform,
                    $customer['username']
                );
                $this->importRawMessages($conversation, data_get($thread, 'messages.data', []), $pageId);

                $syncedCount++;
            }
        }

        $nextUrl = trim((string) data_get($payload, 'paging.next', ''));

        return [
            'count' => $syncedCount,
            'next_url' => $nextUrl !== '' ? $nextUrl : null,
            'error' => null,
        ];
    }

    /**
     * @return array{id: string, name: string, username: string}|null
     */
    protected function extractCustomerParticipant(mixed $thread, string $pageId): ?array
    {
        $participants = data_get($thread, 'participants.data', []);
        if (! is_array($participants)) {
            return null;
        }

        foreach ($participants as $participant) {
            $pid = (string) ($participant['id'] ?? '');
            $pname = mb_strtolower(trim((string) ($participant['name'] ?? '')));
            $pusername = mb_strtolower(ltrim(trim((string) ($participant['username'] ?? '')), '@'));

            if ($pid === '' || ($pageId !== '' && $pid === $pageId)) {
                continue;
            }

            if (str_contains($pname, 'ascents') || str_contains($pusername, 'ascents')) {
                continue;
            }

            return [
                'id' => $pid,
                'name' => trim((string) ($participant['name'] ?? '')),
                'username' => ltrim(trim((string) ($participant['username'] ?? '')), '@'),
            ];
        }

        return null;
    }

    protected function upsertMetaConversation(
        string $senderPsid,
        string $clientName,
        ?string $updatedTime,
        string $platform = 'messenger',
        string $clientUsername = ''
    ): Conversation {
        $conversation = Conversation::firstOrCreate(
            ['sender_psid' => $senderPsid],
            [
                'client_name' => $clientName !== '' ? $clientName : null,
                'client_username' => $clientUsername !== '' ? $clientUsername : null,
                'platform' => $platform,
                'is_paused_for_human' => false,
            ]
        );

        $updates = [];
        if ($clientName !== '' && $conversation->client_name !== $clientName) {
            $updates['client_name'] = $clientName;
        }
        if ($clientUsername !== '' && $conversation->client_username !== $clientUsername) {
            $updates['client_username'] = $clientUsername;
        }
        if ($platform !== '' && $conversation->platform !== $platform) {
            $updates['platform'] = $platform;
        }
        if (! empty($updates)) {
            $conversation->update($updates);
        }

        if (! empty($updatedTime)) {
            $updatedAt = Carbon::parse($updatedTime)->utc();
            $conversation->timestamps = false;
            $conversation->forceFill(['updated_at' => $updatedAt])->saveQuietly();
            $conversation->timestamps = true;
        }

        return $conversation;
    }

    protected function importRawMessages(Conversation $conversation, mixed $rawMessages, string $pageId): void
    {
        if (! is_array($rawMessages) || empty($rawMessages)) {
            return;
        }

        $existingMessages = $conversation->messages()->oldest('id')->get();

        foreach (array_reverse($rawMessages) as $rawMsg) {
            $text = trim((string) ($rawMsg['message'] ?? ''));
            $attachments = $this->extractImageAttachments($rawMsg);

            if ($text === '' && empty($attachments)) {
                continue;
            }

            $fromId = trim((string) data_get($rawMsg, 'from.id', ''));
            $fromName = mb_strtolower(trim((string) data_get($rawMsg, 'from.name', '')));
            $toIds = collect(data_get($rawMsg, 'to.data', []))
                ->pluck('id')
                ->filter()
                ->map(fn ($id) => trim((string) $id))
                ->all();

            // Always trust explicit sender/recipient IDs from Meta Graph API first
            if ($fromId !== '' && $fromId === $conversation->sender_psid) {
                $role = 'user';
            } elseif (($pageId !== '' && $fromId === $pageId) || ($fromId !== '' && $fromId !== $conversation->sender_psid)) {
                $role = 'model';
            } elseif (in_array($conversation->sender_psid, $toIds, true)) {
                $role = 'model';
            } elseif ($fromName !== '' && str_contains($fromName, 'ascents')) {
                $role = 'model';
            } else {
                $role = 'user';
            }

            $timestamp = ! empty($rawMsg['created_time']) ? Carbon::parse($rawMsg['created_time'])->utc() : null;

            $matchedExisting = $existingMessages->first(function (Message $existing) use ($text, $timestamp, $attachments) {
                if (trim((string) $existing->content) !== $text) {
                    return false;
                }

                if ($text === '' && count($existing->attachments ?? []) !== count($attachments)) {
                    return false;
                }

                if ($timestamp && $existing->created_at) {
                    $existingTime = $existing->created_at instanceof Carbon
                        ? $existing->created_at
                        : Carbon::parse((string) $existing->created_at);

                    return abs($existingTime->diffInSeconds($timestamp)) <= 5;
                }

                return $text !== '';
            });

            if ($matchedExisting) {
                $updates = [];

                if ($matchedExisting->role !== $role) {
                    $updates['role'] = $role;
                }

                if (! empty($attachments) && $matchedExisting->attachments !== $attachments) {
                    $updates['attachments'] = $attachments;
                }

                if (! empty($updates)) {
                    $matchedExisting->timestamps = false;
                    $matchedExisting->forceFill($updates)->saveQuietly();
                    $matchedExisting->timestamps = true;
                }

                continue;
            }

            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'role' => $role,
                'content' => $text,
                'attachments' => ! empty($attachments) ? $attachments : null,
            ]);

            if ($timestamp) {
                $msg->timestamps = false;
                $msg->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->saveQuietly();
                $msg->timestamps = true;
            }

            $existingMessages->push($msg);
        }
    }

    /**
     * @return array<int, array{url: string, name: string}>
     */
    protected function extractImageAttachments(mixed $rawMsg): array
    {
        $items = data_get($rawMsg, 'attachments.data', []);
        if (! is_array($items) || empty($items)) {
            return [];
        }

        $images = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $mimeType = mb_strtolower(trim((string) ($item['mime_type'] ?? '')));
            $url = trim((string) data_get($item, 'image_data.url', ''));

            if ($url === '') {
                $url = trim((string) data_get($item, 'image_data.preview_url', ''));
            }

            if ($url === '' && str_starts_with($mimeType, 'image/')) {
                $url = trim((string) ($item['file_url'] ?? ''));
            }

            if ($url === '' || ! str_starts_with($url, 'http')) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));

            $images[] = [
                'url' => $url,
                'name' => $name !== '' ? $name : 'Image',
            ];
        }

        return $images;
    }

    /**
     * @param  array{id: string, thread_id: string, name: string, username: string, updated_time: ?string}  $entry
     */
    protected function participantMatchesNeedle(array $entry, string $needle): bool
    {
        return str_contains(mb_strtolower($entry['name']), $needle)
            || ($entry['username'] !== '' && str_contains(mb_strtolower($entry['username']), $needle))
            || str_contains(mb_strtolower($entry['id']), $needle);
    }

    /**
     * @param  array{id: string, thread_id: string, name: string, username: string, updated_time: ?string}  $entry
     */
    protected function hydrateMatchedSearchThread(
        array $entry,
        string $platform,
        string $pageAccessToken,
        string $graphVersion,
        string $pageId
    ): void {
        $conversation = $this->upsertMetaConversation(
            $entry['id'],
            $entry['name'],
            $entry['updated_time'],
            $platform,
            $entry['username']
        );

        if ($conversation->messages()->count() === 0 && $entry['thread_id'] !== '') {
            $msgResponse = Http::withToken($pageAccessToken)
                ->timeout(10)
                ->get("https://graph.facebook.com/{$graphVersion}/{$entry['thread_id']}", [
                    'fields' => 'messages.limit(1){message,from,to,created_time,attachments{mime_type,name,image_data,file_url}}',
                ]);

            if ($msgResponse->successful()) {
                $this->importRawMessages($conversation, data_get($msgResponse->json(), 'messages.data', []), $pageId);
            }
        }
    }
}
