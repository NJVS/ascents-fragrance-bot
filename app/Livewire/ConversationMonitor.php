<?php

namespace App\Livewire;

use App\Models\Conversation;
use Livewire\Component;

class ConversationMonitor extends Component
{
    public ?int $selectedConversationId = null;

    public string $search = '';

    public string $filterStatus = 'all';

    public function mount(): void
    {
        $first = Conversation::latest('updated_at')->first();
        $this->selectedConversationId = $first?->id;
    }

    public function selectConversation(int $conversationId): void
    {
        $this->selectedConversationId = $conversationId;
    }

    public function toggleHumanTakeover(int $conversationId): void
    {
        $conversation = Conversation::findOrFail($conversationId);

        $conversation->update([
            'is_paused_for_human' => ! $conversation->is_paused_for_human,
        ]);
    }

    public function render()
    {
        $conversationsQuery = Conversation::with('latestMessage')
            ->withCount('messages')
            ->latest('updated_at');

        if ($this->search !== '') {
            $conversationsQuery->where('sender_psid', 'like', '%'.trim($this->search).'%');
        }

        if ($this->filterStatus === 'paused') {
            $conversationsQuery->where('is_paused_for_human', true);
        } elseif ($this->filterStatus === 'active') {
            $conversationsQuery->where('is_paused_for_human', false);
        }

        $conversations = $conversationsQuery->get();

        $selectedConversation = $this->selectedConversationId
            ? Conversation::with(['messages' => fn ($q) => $q->oldest('id')])->find($this->selectedConversationId)
            : $conversations->first();

        return view('livewire.conversation-monitor', [
            'conversations' => $conversations,
            'selectedConversation' => $selectedConversation,
        ]);
    }
}

