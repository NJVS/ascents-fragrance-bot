<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\ReplyTemplate;
use App\Services\MetaInboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ConversationThreadController extends Controller
{
    /**
     * Return latest N messages (default 10) and metadata for a single conversation in 1 fast query.
     */
    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $limit = min(max((int) $request->integer('limit', 10), 1), 50);

        $totalCount = $conversation->messages()->count();
        $messages = $conversation->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($limit)
            ->get()
            ->reverse()
            ->values();

        $olderUrl = Cache::get("meta_thread_older_url:{$conversation->id}");
        $olderUrl = is_string($olderUrl) && $olderUrl !== '' ? $olderUrl : null;

        return response()->json([
            'conversation' => $this->formatConversation($conversation, $totalCount),
            'messages' => $this->formatMessages($messages),
            'has_more' => $totalCount > $messages->count() || $olderUrl !== null,
            'older_url' => $olderUrl,
        ]);
    }

    /**
     * Silently check Meta Graph API for newer messages (honoring the 3-minute cooldown)
     * and return updated latest 10 messages only if synced.
     */
    public function syncMeta(Conversation $conversation, MetaInboxService $metaInbox): JsonResponse
    {
        $result = $metaInbox->loadConversationThread($conversation);

        if ($result['error'] !== null) {
            return response()->json([
                'synced' => false,
                'error' => $result['error'],
                'older_url' => $result['older_url'],
            ]);
        }

        if (! $result['synced']) {
            return response()->json([
                'synced' => false,
                'error' => null,
                'older_url' => $result['older_url'],
            ]);
        }

        $conversation->refresh();
        $totalCount = $conversation->messages()->count();
        $messages = $conversation->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(10)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'synced' => true,
            'error' => null,
            'conversation' => $this->formatConversation($conversation, $totalCount),
            'messages' => $this->formatMessages($messages),
            'has_more' => $totalCount > $messages->count() || $result['older_url'] !== null,
            'older_url' => $result['older_url'],
        ]);
    }

    /**
     * Load the next 10 older messages strictly before before_id (from Postgres first, then Meta cursor).
     */
    public function olderMessages(Request $request, Conversation $conversation, MetaInboxService $metaInbox): JsonResponse
    {
        $beforeId = $request->integer('before_id');
        $olderUrl = trim((string) $request->input('older_url', ''));
        $limit = 10;

        $pivot = $beforeId > 0
            ? $conversation->messages()->find($beforeId)
            : null;

        $olderMessages = $this->queryOlderThan($conversation, $pivot, $limit);
        $error = null;

        if ($olderMessages->count() < $limit && $olderUrl !== '') {
            $metaResult = $metaInbox->loadOlderThreadMessages($conversation, $olderUrl);
            $olderUrl = (string) ($metaResult['older_url'] ?? '');
            $error = $metaResult['error'];

            if ($metaResult['count'] > 0) {
                $olderMessages = $this->queryOlderThan($conversation, $pivot, $limit);
            }
        }

        $oldestReturned = $olderMessages->first();
        $hasMoreInDb = $oldestReturned
            ? $this->queryOlderThan($conversation, $oldestReturned, 1)->isNotEmpty()
            : false;

        $totalCount = $conversation->messages()->count();

        return response()->json([
            'messages' => $this->formatMessages($olderMessages),
            'has_more' => $hasMoreInDb || $olderUrl !== '',
            'older_url' => $olderUrl !== '' ? $olderUrl : null,
            'total_count' => $totalCount,
            'error' => $error,
        ]);
    }

    /**
     * Refresh a single customer's name and username from Meta Graph API.
     */
    public function syncProfile(Conversation $conversation, MetaInboxService $metaInbox): JsonResponse
    {
        $notice = $metaInbox->syncClientProfile($conversation);
        $conversation->refresh();

        return response()->json([
            'notice' => $notice,
            'conversation' => $this->formatConversation($conversation, $conversation->messages()->count()),
        ]);
    }

    protected function queryOlderThan(Conversation $conversation, ?Message $pivot, int $limit)
    {
        $query = $conversation->messages();

        if ($pivot) {
            $query->where(function ($q) use ($pivot) {
                $q->where('created_at', '<', $pivot->created_at)
                    ->orWhere(function ($sameTime) use ($pivot) {
                        $sameTime->where('created_at', '=', $pivot->created_at)
                            ->where('id', '<', $pivot->id);
                    });
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($limit)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatConversation(Conversation $conversation, int $messagesCount): array
    {
        $displayName = $conversation->display_name;
        $initials = collect(explode(' ', trim(ltrim($displayName, '@'))))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        return [
            'id' => $conversation->id,
            'display_name' => $displayName,
            'initials' => $initials ?: 'C',
            'client_name' => $conversation->client_name,
            'client_username' => $conversation->client_username ? '@'.ltrim($conversation->client_username, '@') : null,
            'platform' => $conversation->platform ?: 'messenger',
            'sender_psid' => $conversation->sender_psid,
            'is_paused_for_human' => (bool) $conversation->is_paused_for_human,
            'messages_count' => $messagesCount,
            'last_activity' => $conversation->updated_at?->timezone('Asia/Manila')->format('M d, Y h:i A').' PHT',
            'updated_at_ts' => $conversation->updated_at?->timestamp ?? 0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function formatMessages($messages): array
    {
        $singleImageMap = ReplyTemplate::singleImageAssetMap();

        return $messages->map(function (Message $msg) use ($singleImageMap) {
            $attachments = is_array($msg->attachments) ? array_values($msg->attachments) : [];
            $content = trim((string) $msg->content);
            $systemEvent = Message::detectSystemEvent($content, $attachments);
            $segments = [];

            if ($systemEvent === null && $msg->role !== 'user') {
                foreach (ReplyTemplate::parseReplySegments($content) as $seg) {
                    if ($seg['type'] === 'text') {
                        $segments[] = ['type' => 'text', 'content' => $seg['content']];
                    } elseif (isset($singleImageMap[$seg['type']])) {
                        $segments[] = ['type' => 'badge', 'tone' => 'amber', 'label' => $singleImageMap[$seg['type']]['label']];
                    } elseif ($seg['type'] === 'package_images') {
                        $segments[] = ['type' => 'badge', 'tone' => 'emerald', 'label' => 'Sent 5 Package, Scent & Social images'];
                    }
                }
            }

            return [
                'id' => $msg->id,
                'role' => $msg->role,
                'content' => $content,
                'time' => $msg->created_at?->timezone('Asia/Manila')->format('M d, h:i A') ?? '',
                'created_at_ts' => $msg->created_at?->timestamp ?? 0,
                'system_event' => $systemEvent,
                'segments' => $segments,
                'attachments' => $attachments,
            ];
        })->values()->all();
    }
}
