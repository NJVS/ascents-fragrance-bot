<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\MetaHandoverService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class ConversationMonitor extends Component
{
    use WithPagination;

    public ?int $selectedConversationId = null;

    public bool $showThreadModal = false;

    public string $modalTab = 'thread';

    public ?int $pendingTakeoverConversationId = null;

    public bool $showTakeoverConfirmModal = false;

    public string $search = '';

    public string $filterStatus = 'all';

    public ?string $profileSyncNotice = null;

    public ?string $threadSyncNotice = null;

    public ?string $inboxSyncNotice = null;

    public ?string $metaNextPageUrl = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    /**
     * Sync ONLY the latest 10 conversations from Meta Business Suite Inbox (fast single request).
     * Subsequent batches of 10 are loaded on-demand when clicking Next Page.
     */
    public function syncFromMetaInbox(): void
    {
        $this->inboxSyncNotice = null;
        $this->metaNextPageUrl = null;

        $pageAccessToken = (string) config('services.meta.page_access_token', '');
        $graphVersion = (string) config('services.meta.graph_version', 'v21.0');

        if ($pageAccessToken === '' || $pageAccessToken === 'your_meta_page_access_token_here') {
            $this->inboxSyncNotice = 'META_PAGE_ACCESS_TOKEN is not configured yet.';

            return;
        }

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);
            $url = "https://graph.facebook.com/{$graphVersion}/me/conversations";

            $batch = $this->fetchAndImportMetaPage($url, [
                'fields' => 'participants,updated_time,messages.limit(1){message,from,to,created_time,attachments{mime_type,name,image_data,file_url}}',
                'limit' => 10,
            ], $pageAccessToken, $pageId);

            if ($batch['error'] !== null) {
                $this->inboxSyncNotice = "Meta Sync notice: {$batch['error']}";

                return;
            }

            $this->metaNextPageUrl = $batch['next_url'];
            $this->resetPage();

            if ($batch['count'] === 0) {
                $this->inboxSyncNotice = 'No existing Messenger threads were returned by Meta Graph API.';

                return;
            }

            $this->inboxSyncNotice = $this->metaNextPageUrl
                ? "Loaded latest {$batch['count']} conversation(s). Click Next to load 10 more."
                : "Loaded {$batch['count']} conversation(s) from Meta Business Suite Inbox.";
        } catch (Throwable $e) {
            $this->inboxSyncNotice = 'Meta Inbox sync failed: '.$e->getMessage();
        }
    }

    /**
     * Advance pagination; if currently on the last locally loaded page and Meta has more
     * conversations, lazily fetch the next 10 chats from Meta on demand.
     */
    public function goToNextPage(): void
    {
        $currentPaginator = $this->buildConversationsQuery()->paginate(10);

        if (! $currentPaginator->hasMorePages() && $this->metaNextPageUrl && trim($this->search) === '') {
            $pageAccessToken = (string) config('services.meta.page_access_token', '');
            $graphVersion = (string) config('services.meta.graph_version', 'v21.0');

            if ($pageAccessToken !== '' && $pageAccessToken !== 'your_meta_page_access_token_here') {
                try {
                    $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);
                    $batch = $this->fetchAndImportMetaPage($this->metaNextPageUrl, [], $pageAccessToken, $pageId);

                    if ($batch['error'] === null) {
                        $this->metaNextPageUrl = $batch['next_url'];
                        if ($batch['count'] > 0) {
                            $this->inboxSyncNotice = "Loaded {$batch['count']} more conversation(s) from Meta Inbox.";
                        }
                    } else {
                        $this->inboxSyncNotice = "Meta Sync notice: {$batch['error']}";
                    }
                } catch (Throwable $e) {
                    $this->inboxSyncNotice = 'Could not load next 10 from Meta: '.$e->getMessage();
                }
            }
        }

        $this->nextPage();
    }

    /**
     * Fast lightweight search across Meta Business Suite Inbox (fetches participant names only,
     * no nested message bodies) so any client can be found without preloading hundreds of chats.
     */
    public function searchMetaInbox(): void
    {
        $term = trim($this->search);
        if ($term === '') {
            return;
        }

        $this->inboxSyncNotice = null;
        $pageAccessToken = (string) config('services.meta.page_access_token', '');
        $graphVersion = (string) config('services.meta.graph_version', 'v21.0');

        if ($pageAccessToken === '' || $pageAccessToken === 'your_meta_page_access_token_here') {
            $this->inboxSyncNotice = 'META_PAGE_ACCESS_TOKEN is not configured yet.';

            return;
        }

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);
            $nextUrl = "https://graph.facebook.com/{$graphVersion}/me/conversations";
            $pagesScanned = 0;
            $maxScanPages = 10; // Fast lightweight participant-only scan (100 threads/page)
            $matchedCount = 0;
            $needle = mb_strtolower(ltrim($term, '@'));

            while ($nextUrl !== '' && $pagesScanned < $maxScanPages) {
                $response = $pagesScanned === 0
                    ? Http::withToken($pageAccessToken)->timeout(12)->get($nextUrl, [
                        'fields' => 'id,participants,updated_time',
                        'limit' => 100,
                    ])
                    : Http::withToken($pageAccessToken)->timeout(12)->get($nextUrl);

                if (! $response->successful()) {
                    if ($pagesScanned === 0) {
                        $errorMessage = data_get($response->json(), 'error.message', 'Unable to search Meta Inbox.');
                        $this->inboxSyncNotice = "Meta Search notice: {$errorMessage}";

                        return;
                    }
                    break;
                }

                $payload = $response->json();
                $threads = data_get($payload, 'data', []);
                if (! is_array($threads) || empty($threads)) {
                    break;
                }

                foreach ($threads as $thread) {
                    $customer = $this->extractCustomerParticipant($thread, $pageId);
                    if (! $customer) {
                        continue;
                    }

                    $nameMatch = str_contains(mb_strtolower($customer['name']), $needle);
                    $idMatch = str_contains(mb_strtolower($customer['id']), $needle);

                    if (! $nameMatch && ! $idMatch) {
                        continue;
                    }

                    $conversation = $this->upsertMetaConversation($customer['id'], $customer['name'], $thread['updated_time'] ?? null);

                    // Hydrate recent messages for the matched thread only
                    if ($conversation->messages()->count() === 0 && ! empty($thread['id'])) {
                        $msgResponse = Http::withToken($pageAccessToken)
                            ->timeout(10)
                            ->get("https://graph.facebook.com/{$graphVersion}/{$thread['id']}", [
                                'fields' => 'messages.limit(1){message,from,to,created_time,attachments{mime_type,name,image_data,file_url}}',
                            ]);

                        if ($msgResponse->successful()) {
                            $this->importRawMessages($conversation, data_get($msgResponse->json(), 'messages.data', []), $pageId);
                        }
                    }

                    $matchedCount++;
                }

                $pagesScanned++;
                $nextUrl = trim((string) data_get($payload, 'paging.next', ''));
            }

            $this->resetPage();
            $this->inboxSyncNotice = $matchedCount > 0
                ? "Found and synced {$matchedCount} matching conversation(s) for \"{$term}\" from Meta Inbox."
                : "No additional conversations matching \"{$term}\" were found in Meta Inbox.";
        } catch (Throwable $e) {
            $this->inboxSyncNotice = 'Meta Inbox search failed: '.$e->getMessage();
        }
    }

    protected function resolveMetaPageId(string $pageAccessToken, string $graphVersion): string
    {
        $cached = Cache::get('meta_connected_page_id');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $meResponse = Http::withToken($pageAccessToken)
            ->timeout(8)
            ->get("https://graph.facebook.com/{$graphVersion}/me", [
                'fields' => 'id',
            ]);

        $pageId = $meResponse->successful()
            ? trim((string) data_get($meResponse->json(), 'id', ''))
            : '';

        if ($pageId !== '') {
            Cache::put('meta_connected_page_id', $pageId, now()->addHours(24));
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
        string $pageId
    ): array {
        $response = empty($queryParams)
            ? Http::withToken($pageAccessToken)->timeout(15)->get($url)
            : Http::withToken($pageAccessToken)->timeout(15)->get($url, $queryParams);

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

                $conversation = $this->upsertMetaConversation($customer['id'], $customer['name'], $thread['updated_time'] ?? null);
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
     * @return array{id: string, name: string}|null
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

            if ($pid === '' || ($pageId !== '' && $pid === $pageId)) {
                continue;
            }

            if ($pageId === '' && str_contains($pname, 'ascents')) {
                continue;
            }

            return [
                'id' => $pid,
                'name' => trim((string) ($participant['name'] ?? '')),
            ];
        }

        return null;
    }

    protected function upsertMetaConversation(string $senderPsid, string $clientName, ?string $updatedTime): Conversation
    {
        $conversation = Conversation::firstOrCreate(
            ['sender_psid' => $senderPsid],
            [
                'client_name' => $clientName !== '' ? $clientName : null,
                'platform' => 'messenger',
                'is_paused_for_human' => false,
            ]
        );

        if ($clientName !== '' && $conversation->client_name !== $clientName) {
            $conversation->update(['client_name' => $clientName]);
        }

        if (! empty($updatedTime)) {
            $updatedAt = Carbon::parse($updatedTime);
            $conversation->timestamps = false;
            $conversation->forceFill(['updated_at' => $updatedAt])->saveQuietly();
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
            $timestamp = ! empty($rawMsg['created_time']) ? Carbon::parse($rawMsg['created_time']) : null;

            $matchedExisting = $existingMessages->first(function (Message $existing) use ($text, $timestamp, $attachments) {
                if (trim((string) $existing->content) !== $text) {
                    return false;
                }

                if ($text === '' && count($existing->attachments ?? []) !== count($attachments)) {
                    return false;
                }

                if ($timestamp && $existing->created_at) {
                    return abs($existing->created_at->diffInSeconds($timestamp)) <= 5;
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
            }

            $existingMessages->push($msg);
        }
    }

    /**
     * Extract image attachment metadata from a Meta Graph API message payload.
     *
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

    public function selectConversation(int $conversationId): void
    {
        $this->selectedConversationId = $conversationId;
        $this->modalTab = 'thread';
        $this->profileSyncNotice = null;
        $this->threadSyncNotice = null;
        $this->showThreadModal = true;
    }

    public function closeThreadModal(): void
    {
        $this->showThreadModal = false;
        $this->selectedConversationId = null;
        $this->profileSyncNotice = null;
        $this->threadSyncNotice = null;
    }

    /**
     * Lazy-load the full message history and fresh image attachments for the currently open
     * thread directly from Meta Graph API (triggered automatically via wire:init on modal open).
     */
    public function loadSelectedThread(): void
    {
        $this->threadSyncNotice = null;

        if (! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::find($this->selectedConversationId);
        if (! $conversation) {
            return;
        }

        $pageAccessToken = (string) config('services.meta.page_access_token', '');
        $graphVersion = (string) config('services.meta.graph_version', 'v21.0');

        if ($pageAccessToken === '' || $pageAccessToken === 'your_meta_page_access_token_here') {
            return;
        }

        try {
            $pageId = $this->resolveMetaPageId($pageAccessToken, $graphVersion);

            $response = Http::withToken($pageAccessToken)
                ->timeout(20)
                ->get("https://graph.facebook.com/{$graphVersion}/me/conversations", [
                    'user_id' => $conversation->sender_psid,
                    'fields' => 'participants,updated_time,messages.limit(25){message,from,to,created_time,attachments{mime_type,name,image_data,file_url}}',
                ]);

            if (! $response->successful()) {
                $errorMsg = data_get($response->json(), 'error.message', 'HTTP '.$response->status());
                $this->threadSyncNotice = "Could not load latest messages from Meta: {$errorMsg}";

                return;
            }

            $thread = data_get($response->json(), 'data.0');
            if (! is_array($thread)) {
                return;
            }

            $customer = $this->extractCustomerParticipant($thread, $pageId);
            if ($customer && $customer['name'] !== '' && $conversation->client_name !== $customer['name']) {
                $conversation->update(['client_name' => $customer['name']]);
            }

            $rawMessages = data_get($thread, 'messages.data', []);
            $this->importRawMessages($conversation, $rawMessages, $pageId);
        } catch (Throwable $e) {
            $this->threadSyncNotice = 'Could not load latest messages from Meta: '.$e->getMessage();
        }
    }

    public function setModalTab(string $tab): void
    {
        if (in_array($tab, ['thread', 'details'], true)) {
            $this->modalTab = $tab;
        }
    }

    public function requestTakeoverConfirmation(int $conversationId): void
    {
        $this->pendingTakeoverConversationId = $conversationId;
        $this->showTakeoverConfirmModal = true;
    }

    public function cancelTakeoverConfirmation(): void
    {
        $this->showTakeoverConfirmModal = false;
        $this->pendingTakeoverConversationId = null;
    }

    public function confirmTakeoverToggle(): void
    {
        if ($this->pendingTakeoverConversationId !== null) {
            $this->toggleHumanTakeover($this->pendingTakeoverConversationId);
        }

        $this->showTakeoverConfirmModal = false;
        $this->pendingTakeoverConversationId = null;
    }

    public function toggleHumanTakeover(int $conversationId): void
    {
        $conversation = Conversation::findOrFail($conversationId);
        $nextPausedState = ! $conversation->is_paused_for_human;

        $conversation->update([
            'is_paused_for_human' => $nextPausedState,
        ]);

        $handoverService = app(MetaHandoverService::class);
        if ($nextPausedState) {
            $handoverService->handOffToHumanInbox(
                $conversation->sender_psid,
                (string) ($conversation->platform ?: 'messenger'),
                'Human Takeover enabled manually from admin dashboard'
            );
        } else {
            $handoverService->resumeAiControl(
                $conversation->sender_psid,
                'AI auto-responder resumed manually from admin dashboard'
            );
        }
    }

    public function syncClientProfile(int $conversationId): void
    {
        $this->profileSyncNotice = null;
        $conversation = Conversation::findOrFail($conversationId);

        $pageAccessToken = config('services.meta.page_access_token');
        $graphVersion = config('services.meta.graph_version', 'v21.0');

        if (empty($pageAccessToken) || $pageAccessToken === 'your_meta_page_access_token_here') {
            $this->profileSyncNotice = 'META_PAGE_ACCESS_TOKEN is not configured in .env yet.';

            return;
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
                $this->profileSyncNotice = "Graph API notice: {$errorMessage}";

                return;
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

            $this->profileSyncNotice = 'Client profile synced from Meta Graph API.';
        } catch (Throwable $e) {
            $this->profileSyncNotice = 'Profile sync failed: '.$e->getMessage();
        }
    }

    protected function buildConversationsQuery()
    {
        $conversationsQuery = Conversation::with('latestMessage')
            ->withCount('messages')
            ->latest('updated_at');

        if (trim($this->search) !== '') {
            $rawTerm = trim($this->search);
            $cleanUsernameTerm = ltrim($rawTerm, '@');

            $conversationsQuery->where(function ($query) use ($rawTerm, $cleanUsernameTerm) {
                $query->where('client_name', 'like', "%{$rawTerm}%")
                    ->orWhere('client_username', 'like', "%{$cleanUsernameTerm}%")
                    ->orWhere('sender_psid', 'like', "%{$rawTerm}%");
            });
        }

        if ($this->filterStatus === 'paused') {
            $conversationsQuery->where('is_paused_for_human', true);
        } elseif ($this->filterStatus === 'active') {
            $conversationsQuery->where('is_paused_for_human', false);
        }

        return $conversationsQuery;
    }

    public function render()
    {
        $conversations = $this->buildConversationsQuery()->paginate(10);

        $selectedConversation = $this->selectedConversationId
            ? Conversation::withCount('messages')
                ->with(['messages' => fn ($q) => $q->oldest('id')])
                ->find($this->selectedConversationId)
            : null;

        $pendingTakeoverConversation = $this->pendingTakeoverConversationId
            ? Conversation::find($this->pendingTakeoverConversationId)
            : null;

        return view('livewire.conversation-monitor', [
            'conversations' => $conversations,
            'selectedConversation' => $selectedConversation,
            'pendingTakeoverConversation' => $pendingTakeoverConversation,
        ]);
    }
}
