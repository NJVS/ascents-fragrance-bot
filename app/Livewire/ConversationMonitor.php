<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\MetaHandoverService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Throwable;

class ConversationMonitor extends Component
{
    public ?int $selectedConversationId = null;

    public bool $showThreadModal = false;

    public string $modalTab = 'thread';

    public ?int $pendingTakeoverConversationId = null;

    public bool $showTakeoverConfirmModal = false;

    public string $search = '';

    public string $filterStatus = 'all';

    public ?string $profileSyncNotice = null;

    public ?string $inboxSyncNotice = null;

    public function syncFromMetaInbox(): void
    {
        $this->inboxSyncNotice = null;

        $pageAccessToken = config('services.meta.page_access_token');
        $graphVersion = config('services.meta.graph_version', 'v21.0');

        if (empty($pageAccessToken) || $pageAccessToken === 'your_meta_page_access_token_here') {
            $this->inboxSyncNotice = 'META_PAGE_ACCESS_TOKEN is not configured yet.';

            return;
        }

        try {
            $pageId = '';
            $meResponse = Http::withToken($pageAccessToken)
                ->timeout(8)
                ->get("https://graph.facebook.com/{$graphVersion}/me", [
                    'fields' => 'id',
                ]);

            if ($meResponse->successful()) {
                $pageId = (string) data_get($meResponse->json(), 'id', '');
            }

            $response = Http::withToken($pageAccessToken)
                ->timeout(15)
                ->get("https://graph.facebook.com/{$graphVersion}/me/conversations", [
                    'fields' => 'participants,updated_time,messages.limit(10){message,from,created_time}',
                    'limit' => 25,
                ]);

            if (! $response->successful()) {
                $errorMessage = data_get($response->json(), 'error.message', 'Unable to fetch conversations from Meta Graph API.');
                $this->inboxSyncNotice = "Meta Sync notice: {$errorMessage}";

                return;
            }

            $threads = data_get($response->json(), 'data', []);
            if (! is_array($threads) || empty($threads)) {
                $this->inboxSyncNotice = 'No existing Messenger threads were returned by Meta Graph API.';

                return;
            }

            $syncedCount = 0;

            foreach ($threads as $thread) {
                $participants = data_get($thread, 'participants.data', []);
                if (! is_array($participants)) {
                    continue;
                }

                $customer = null;
                foreach ($participants as $participant) {
                    $pid = (string) ($participant['id'] ?? '');
                    if ($pid !== '' && $pid !== $pageId) {
                        $customer = $participant;
                        break;
                    }
                }

                if (! is_array($customer) || empty($customer['id'])) {
                    continue;
                }

                $senderPsid = (string) $customer['id'];
                $clientName = trim((string) ($customer['name'] ?? ''));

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

                // Import recent messages if this conversation has no stored messages yet
                if ($conversation->messages()->count() === 0) {
                    $rawMessages = data_get($thread, 'messages.data', []);
                    if (is_array($rawMessages)) {
                        foreach (array_reverse($rawMessages) as $rawMsg) {
                            $text = trim((string) ($rawMsg['message'] ?? ''));
                            if ($text === '') {
                                continue;
                            }

                            $fromId = (string) data_get($rawMsg, 'from.id', '');
                            $role = ($pageId !== '' && $fromId === $pageId) ? 'model' : 'user';

                            $msg = Message::create([
                                'conversation_id' => $conversation->id,
                                'role' => $role,
                                'content' => $text,
                            ]);

                            if (! empty($rawMsg['created_time'])) {
                                $timestamp = Carbon::parse($rawMsg['created_time']);
                                $msg->timestamps = false;
                                $msg->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->saveQuietly();
                            }
                        }
                    }
                }

                if (! empty($thread['updated_time'])) {
                    $updatedAt = Carbon::parse($thread['updated_time']);
                    $conversation->timestamps = false;
                    $conversation->forceFill(['updated_at' => $updatedAt])->saveQuietly();
                }

                $syncedCount++;
            }

            $this->inboxSyncNotice = "Synced {$syncedCount} existing conversation(s) from Meta Business Suite Inbox.";
        } catch (Throwable $e) {
            $this->inboxSyncNotice = 'Meta Inbox sync failed: '.$e->getMessage();
        }
    }

    public function selectConversation(int $conversationId): void
    {
        $this->selectedConversationId = $conversationId;
        $this->modalTab = 'thread';
        $this->profileSyncNotice = null;
        $this->showThreadModal = true;
    }

    public function closeThreadModal(): void
    {
        $this->showThreadModal = false;
        $this->profileSyncNotice = null;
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

    public function render()
    {
        $conversationsQuery = Conversation::with('latestMessage')
            ->withCount('messages')
            ->latest('updated_at');

        if (trim($this->search) !== '') {
            $rawTerm = trim($this->search);
            $cleanUsernameTerm = ltrim($rawTerm, '@');

            $conversationsQuery->where(function ($query) use ($rawTerm, $cleanUsernameTerm) {
                $query->where('client_name', 'like', "%{$rawTerm}%")
                    ->orWhere('client_username', 'like', "%{$cleanUsernameTerm}%");
            });
        }

        if ($this->filterStatus === 'paused') {
            $conversationsQuery->where('is_paused_for_human', true);
        } elseif ($this->filterStatus === 'active') {
            $conversationsQuery->where('is_paused_for_human', false);
        }

        $conversations = $conversationsQuery->get();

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
