<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Services\MetaHandoverService;
use App\Services\MetaInboxService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ConversationMonitor extends Component
{
    use WithPagination;

    public ?int $selectedConversationId = null;

    public bool $showThreadModal = false;

    public string $modalTab = 'thread';

    public int $messagesLimit = 10;

    public ?string $metaOlderMessagesUrl = null;

    public ?int $pendingTakeoverConversationId = null;

    public bool $showTakeoverConfirmModal = false;

    public string $search = '';

    public string $filterStatus = 'all';

    public string $filterPlatform = 'all';

    public ?string $profileSyncNotice = null;

    public ?string $threadSyncNotice = null;

    public ?string $inboxSyncNotice = null;

    public ?string $metaNextPageUrl = null;

    public string $metaNextPagePlatform = 'messenger';

    public ?string $metaSearchNextUrl = null;

    public function updatingSearch(): void
    {
        $this->metaSearchNextUrl = null;
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterPlatform(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function conversations(): LengthAwarePaginator
    {
        return $this->buildConversationsQuery()
            ->with('latestMessage')
            ->withCount('messages')
            ->latest('updated_at')
            ->paginate(10);
    }

    #[Computed]
    public function selectedConversation(): ?Conversation
    {
        if (! $this->selectedConversationId) {
            return null;
        }

        return Conversation::withCount('messages')->find($this->selectedConversationId);
    }

    /**
     * Fetch ONLY the latest $messagesLimit messages in chronological order (oldest -> newest).
     *
     * @return Collection<int, \App\Models\Message>
     */
    #[Computed]
    public function threadMessages(): Collection
    {
        if (! $this->selectedConversationId) {
            return new Collection;
        }

        return Conversation::find($this->selectedConversationId)
            ?->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($this->messagesLimit)
            ->get()
            ->reverse()
            ->values() ?? new Collection;
    }

    #[Computed]
    public function hasMoreMessages(): bool
    {
        $selected = $this->selectedConversation;
        if (! $selected) {
            return false;
        }

        return $selected->messages_count > $this->messagesLimit || $this->metaOlderMessagesUrl !== null;
    }

    #[Computed]
    public function pendingTakeoverConversation(): ?Conversation
    {
        return $this->pendingTakeoverConversationId
            ? Conversation::find($this->pendingTakeoverConversationId)
            : null;
    }

    public function syncFromMetaInbox(MetaInboxService $metaInbox): void
    {
        $result = $metaInbox->syncLatestInbox();

        $this->metaNextPageUrl = $result['next_url'];
        $this->metaNextPagePlatform = 'messenger';
        $this->inboxSyncNotice = $result['notice'];
        $this->resetPage();
        unset($this->conversations);
    }

    public function goToNextPage(MetaInboxService $metaInbox): void
    {
        // Lightweight single COUNT(*) check instead of running full paginate() twice per click
        $totalLoaded = $this->buildConversationsQuery()->count();
        $hasMoreLocalPages = $totalLoaded > ((int) $this->getPage() * 10);

        if (! $hasMoreLocalPages && trim($this->search) !== '' && $this->metaSearchNextUrl) {
            $this->searchNextMetaBatch($metaInbox, resetToFirstPage: false);
            $this->nextPage();
            unset($this->conversations);

            return;
        }

        if (! $hasMoreLocalPages && $this->metaNextPageUrl && trim($this->search) === '') {
            $result = $metaInbox->fetchNextInboxPage($this->metaNextPageUrl, $this->metaNextPagePlatform);
            $this->metaNextPageUrl = $result['next_url'];

            if ($result['notice'] !== null) {
                $this->inboxSyncNotice = $result['notice'];
            }
        }

        $this->nextPage();
        unset($this->conversations);
    }

    public function searchMetaInbox(MetaInboxService $metaInbox): void
    {
        $term = trim($this->search);
        if ($term === '') {
            return;
        }

        $result = $metaInbox->searchInbox($term);
        $this->metaSearchNextUrl = $result['next_url'];
        $this->inboxSyncNotice = $result['notice'];
        $this->resetPage();
        unset($this->conversations);
    }

    public function searchNextMetaBatch(MetaInboxService $metaInbox, bool $resetToFirstPage = false): void
    {
        $term = trim($this->search);
        if ($term === '' || ! $this->metaSearchNextUrl) {
            return;
        }

        $result = $metaInbox->searchInbox($term, $this->metaSearchNextUrl);
        $this->metaSearchNextUrl = $result['next_url'];
        $this->inboxSyncNotice = $result['notice'];

        if ($resetToFirstPage) {
            $this->resetPage();
        }
        unset($this->conversations);
    }

    public function selectConversation(int $conversationId): void
    {
        $this->selectedConversationId = $conversationId;
        $this->modalTab = 'thread';
        $this->messagesLimit = 10;
        $this->metaOlderMessagesUrl = null;
        $this->profileSyncNotice = null;
        $this->threadSyncNotice = null;
        $this->showThreadModal = true;

        unset($this->selectedConversation, $this->threadMessages, $this->hasMoreMessages);
        $this->dispatch('open-thread-dialog');
        $this->dispatch('thread-messages-loaded');
    }

    public function closeThreadModal(): void
    {
        $this->showThreadModal = false;
        $this->selectedConversationId = null;
        $this->messagesLimit = 10;
        $this->metaOlderMessagesUrl = null;
        $this->profileSyncNotice = null;
        $this->threadSyncNotice = null;

        unset($this->selectedConversation, $this->threadMessages, $this->hasMoreMessages);
    }

    public function loadSelectedThread(MetaInboxService $metaInbox): void
    {
        $this->threadSyncNotice = null;

        if (! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::find($this->selectedConversationId);
        if (! $conversation) {
            return;
        }

        $result = $metaInbox->loadConversationThread($conversation);
        $this->metaOlderMessagesUrl = $result['older_url'];

        if ($result['error'] !== null) {
            $this->threadSyncNotice = $result['error'];

            return;
        }

        if ($result['synced']) {
            unset($this->selectedConversation, $this->threadMessages, $this->hasMoreMessages, $this->conversations);
            $this->dispatch('thread-messages-loaded');
        }
    }

    /**
     * Load the next 10 older messages when the user scrolls to the top of the thread modal.
     * Uses local DB first, then lazily pulls older pages from Meta's messages.paging.next cursor.
     */
    public function loadOlderMessages(MetaInboxService $metaInbox): void
    {
        if (! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::withCount('messages')->find($this->selectedConversationId);
        if (! $conversation) {
            return;
        }

        $nextLimit = $this->messagesLimit + 10;

        // If local DB does not have enough older messages yet and Meta has an older cursor, fetch 10 more from Meta
        if ($conversation->messages_count < $nextLimit && $this->metaOlderMessagesUrl) {
            $result = $metaInbox->loadOlderThreadMessages($conversation, $this->metaOlderMessagesUrl);
            $this->metaOlderMessagesUrl = $result['older_url'];

            if ($result['error'] !== null) {
                $this->threadSyncNotice = $result['error'];
            }
        }

        $this->messagesLimit = $nextLimit;
        unset($this->selectedConversation, $this->threadMessages, $this->hasMoreMessages);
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
        unset($this->pendingTakeoverConversation);
    }

    public function cancelTakeoverConfirmation(): void
    {
        $this->showTakeoverConfirmModal = false;
        $this->pendingTakeoverConversationId = null;
        unset($this->pendingTakeoverConversation);
    }

    public function confirmTakeoverToggle(MetaHandoverService $handoverService): void
    {
        if ($this->pendingTakeoverConversationId !== null) {
            $this->toggleHumanTakeover($this->pendingTakeoverConversationId, $handoverService);
        }

        $this->showTakeoverConfirmModal = false;
        $this->pendingTakeoverConversationId = null;
        unset($this->pendingTakeoverConversation);
    }

    public function toggleHumanTakeover(int $conversationId, ?MetaHandoverService $handoverService = null): void
    {
        $conversation = Conversation::findOrFail($conversationId);
        $nextPausedState = ! $conversation->is_paused_for_human;

        $conversation->update([
            'is_paused_for_human' => $nextPausedState,
        ]);

        $handoverService ??= app(MetaHandoverService::class);
        if ($nextPausedState) {
            $handoverService->handOffToHumanInbox($conversation->sender_psid);
        } else {
            $handoverService->resumeAiControl($conversation->sender_psid);
        }

        unset($this->conversations, $this->selectedConversation);
    }

    public function syncClientProfile(int $conversationId, MetaInboxService $metaInbox): void
    {
        $conversation = Conversation::findOrFail($conversationId);
        $this->profileSyncNotice = $metaInbox->syncClientProfile($conversation);
        unset($this->conversations, $this->selectedConversation);
    }

    protected function buildConversationsQuery()
    {
        $conversationsQuery = Conversation::query();

        if (trim($this->search) !== '') {
            $rawNeedle = '%'.mb_strtolower(trim($this->search)).'%';
            $cleanUsernameNeedle = '%'.mb_strtolower(ltrim(trim($this->search), '@')).'%';

            $conversationsQuery->where(function ($query) use ($rawNeedle, $cleanUsernameNeedle) {
                $query->whereRaw("LOWER(COALESCE(client_name, '')) LIKE ?", [$rawNeedle])
                    ->orWhereRaw("LOWER(COALESCE(client_username, '')) LIKE ?", [$cleanUsernameNeedle])
                    ->orWhereRaw("LOWER(COALESCE(sender_psid, '')) LIKE ?", [$rawNeedle]);
            });
        }

        if ($this->filterStatus === 'paused') {
            $conversationsQuery->where('is_paused_for_human', true);
        } elseif ($this->filterStatus === 'active') {
            $conversationsQuery->where('is_paused_for_human', false);
        }

        if (in_array($this->filterPlatform, ['messenger', 'instagram'], true)) {
            $conversationsQuery->where('platform', $this->filterPlatform);
        }

        return $conversationsQuery;
    }

    public function render()
    {
        return view('livewire.conversation-monitor', [
            'conversations' => $this->conversations,
            'selectedConversation' => $this->selectedConversation,
            'threadMessages' => $this->threadMessages,
            'hasMoreMessages' => $this->hasMoreMessages,
            'pendingTakeoverConversation' => $this->pendingTakeoverConversation,
        ]);
    }
}
