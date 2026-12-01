<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Services\MetaHandoverService;
use App\Services\MetaInboxService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ConversationMonitor extends Component
{
    use WithPagination;

    public ?int $pendingTakeoverConversationId = null;

    public bool $showTakeoverConfirmModal = false;

    public string $search = '';

    public string $filterStatus = 'all';

    public string $filterPlatform = 'all';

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

        unset($this->conversations);
        $this->dispatch('conversation-takeover-updated', id: $conversation->id, isPaused: $nextPausedState);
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
            'pendingTakeoverConversation' => $this->pendingTakeoverConversation,
        ]);
    }
}
