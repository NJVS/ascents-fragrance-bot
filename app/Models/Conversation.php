<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = [
        'sender_psid',
        'client_name',
        'client_username',
        'platform',
        'is_paused_for_human',
    ];

    protected function casts(): array
    {
        return [
            'is_paused_for_human' => 'boolean',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->ofMany([
            'created_at' => 'max',
            'id' => 'max',
        ]);
    }

    /**
     * Friendly client display name for the Admin Dashboard.
     */
    public function getDisplayNameAttribute(): string
    {
        $name = trim((string) $this->client_name);
        if ($name !== '') {
            return $name;
        }

        $username = ltrim(trim((string) $this->client_username), '@');
        if ($username !== '') {
            return '@'.$username;
        }

        return 'Client #'.substr((string) $this->sender_psid, -4);
    }
}
