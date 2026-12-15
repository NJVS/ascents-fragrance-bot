<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'attachments',
    ];

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Detect Meta Business Suite system/activity notices stored as text messages
     * (e.g. lead stage updates, call events, ad/automated-greeting notices) so they
     * render centered with timestamp instead of inside a chat bubble.
     *
     * @param  array<int, mixed>|null  $attachments
     * @return array{kind: 'lead_stage'|'call'|'activity', label: string}|null
     */
    public static function detectSystemEvent(?string $content, ?array $attachments = null): ?array
    {
        if (! empty($attachments)) {
            return null;
        }

        $text = trim((string) $content);
        if ($text === '' || mb_strlen($text) > 220) {
            return null;
        }

        if (
            preg_match('/^Lead stage (?:set|changed|updated) to .+$/iu', $text) === 1
            || preg_match('/^(?:Marked|Moved) (?:as|to) (?:Done|Spam|Follow[- ]?up|Unread|Main|General)\b.*$/iu', $text) === 1
            || preg_match('/^Assigned (?:this conversation )?to .+$/iu', $text) === 1
        ) {
            return ['kind' => 'lead_stage', 'label' => $text];
        }

        if (
            preg_match('/^.+ has requested a call(?: in Messenger)?\.?$/iu', $text) === 1
            || preg_match('/^You (?:can call .+ within the next \d+ days|missed a call from .+|called .+|started a call|ended the call)\.?$/iu', $text) === 1
            || preg_match('/^.+ (?:called you|missed your call|started a call|ended the call|accepted your call request|declined your call request)\.?$/iu', $text) === 1
            || preg_match('/^(?:Audio|Video) call (?:started|ended|missed)\b.*$/iu', $text) === 1
        ) {
            return ['kind' => 'call', 'label' => rtrim($text, '.')];
        }

        if (
            preg_match('/^This chat contains a reply to your ad\.?$/iu', $text) === 1
            || preg_match('/^.+ replied to (?:your|an) ad\.?$/iu', $text) === 1
            || preg_match('/^(.+ replied to your automated welcome message)\.?\s*(?:To change or remove this greeting, visit Messaging settings\.?)?$/iu', $text, $matches) === 1
        ) {
            $label = isset($matches[1]) && $matches[1] !== '' ? trim($matches[1]) : rtrim($text, '.');

            return ['kind' => 'activity', 'label' => $label];
        }

        return null;
    }

    /**
     * @param  array<int, mixed>|null  $attachments
     */
    public static function isSystemEvent(?string $content, ?array $attachments = null): bool
    {
        return self::detectSystemEvent($content, $attachments) !== null;
    }
}

