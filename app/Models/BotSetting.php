<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'system_prompt',
        'model_name',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * Retrieve the singleton/default bot setting record.
     */
    public static function current(): self
    {
        $setting = static::first() ?? static::create([
            'is_enabled' => true,
            'model_name' => config('services.gemini.model', 'gemini-3.5-flash-lite'),
            'system_prompt' => 'You are the official AI concierge for áscents FRAGRANCE.',
        ]);

        if (in_array($setting->model_name, ['gemini-2.5-flash', 'gemini-3.8-flash'], true)) {
            $setting->update(['model_name' => 'gemini-3.5-flash-lite']);
        }

        return $setting;
    }
}

