<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Services\MetaHandoverService;
use App\Services\MetaInboxService;
use Livewire\Component;
use Livewire\WithPagination;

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

    public function syncFromMetaInbox(MetaInboxService $metaInbox): void
    {
        $result = $metaInbox->syncLatestInbox();

        $this->metaNextPageUrl = $result['next_url'];
        $this->metaNextPagePlatform = 'messenger';
        $this->inboxSyncNotice = $result['notice'];
        $this->resetPage();
    }

    public function goToNextPage(MetaInboxService $metaInbox): void
    {
        $currentPaginator = $this->buildConversationsQuery()->paginate(10);

        if (! $currentPaginator->hasMorePages() && trim($this->search) !== '' && $this->metaSearchNextUrl) {
            $this->searchNextMetaBatch($metaInbox, resetToFirstPage: false);
            $this->nextPage();

            return;
        }

        if (! $currentPaginator->hasMorePages() && $this->metaNextPageUrl && trim($this->search) === '') {
            $result = $metaInbox->fetchNextInboxPage($this->metaNextPageUrl, $this->metaNextPagePlatform);
            $this->metaNextPageUrl = $result['next_url'];

            if ($result['notice'] !== null) {
                $this->inboxSyncNotice = $result['notice'];
            }
        }

        $this->nextPage();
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

        $errorNotice = $metaInbox->loadConversationThread($conversation);
        if ($errorNotice !== null) {
            $this->threadSyncNotice = $errorNotice;

            return;
        }

        $this->dispatch('thread-messages-loaded');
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

    public function confirmTakeoverToggle(MetaHandoverService $handoverService): void
    {
        if ($this->pendingTakeoverConversationId !== null) {
            $this->toggleHumanTakeover($this->pendingTakeoverConversationId, $handoverService);
        }

        $this->showTakeoverConfirmModal = false;
        $this->pendingTakeoverConversationId = null;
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
    }

    public function syncClientProfile(int $conversationId, MetaInboxService $metaInbox): void
    {
        $conversation = Conversation::findOrFail($conversationId);
        $this->profileSyncNotice = $metaInbox->syncClientProfile($conversation);
    }

    protected function buildConversationsQuery()
    {
        $conversationsQuery = Conversation::with('latestMessage')
            ->withCount('messages')
            ->latest('updated_at');

        if (trim($this->search) !== '') {
            $rawNeedle = '%'.mb_strtolower(trim($this->search)).'%';
            $cleanUsernameNeedle = '%'.mb_strtolower(ltrim(trim($this->search), '@')).'%';

            $conversationsQuery->where(function ($query) use ($rawNeedle, $cleanUsernameNeedle) {
                $query->whereRaw('LOWER(COALESCE(client_name, \'\')) LIKE ?', [$rawNeedle])
                    ->orWhereRaw('LOWER(COALESCE(client_username, \'\')) LIKE ?', [$cleanUsernameNeedle])
                    ->orWhereRaw('LOWER(COALESCE(sender_psid, \'\')) LIKE ?', [$rawNeedle]);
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
        $conversations = $this->buildConversationsQuery()->paginate(10);

        $selectedConversation = $this->selectedConversationId
            ? Conversation::withCount('messages')
                ->with(['messages' => fn ($q) => $q->orderBy('created_at')->orderBy('id')])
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
