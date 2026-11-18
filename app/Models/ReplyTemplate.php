<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReplyTemplate extends Model
{
    protected $fillable = [
        'title',
        'trigger_topic',
        'template_body',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Replace {name} placeholders in a template string with the resolved customer name.
     */
    public static function replaceNamePlaceholders(string $text, string $customerName = 'there'): string
    {
        $resolvedName = trim($customerName) !== '' ? trim($customerName) : 'there';

        return str_ireplace(['{name}', '{{name}}', '{first_name}'], $resolvedName, $text);
    }

    /**
     * Build the combined systemInstruction text including Today's Date, customer personalization, and active reply templates.
     */
    public static function appendActiveTemplatesToPrompt(string $baseSystemPrompt, string $customerName = 'there'): string
    {
        $resolvedName = trim($customerName) !== '' ? trim($customerName) : 'there';
        $todayDateLine = "Today's Date: ".now()->format('F j, Y');

        $personalizationRule = "The customer's name is {$resolvedName}. Greet them naturally using their first name (e.g. 'Hello {$resolvedName}!'). NEVER use generic pet names like 'love', 'dear', or 'babe'.";

        $cleanBase = trim(static::replaceNamePlaceholders($baseSystemPrompt, $resolvedName));

        if (! str_contains($cleanBase, "Today's Date:")) {
            $cleanBase = $todayDateLine."\n\n".$cleanBase;
        }

        $baseWithPersonalization = trim($cleanBase)."\n\n### CUSTOMER PERSONALIZATION & DATE CONTEXT\n- {$todayDateLine}\n- {$personalizationRule}";

        $activeTemplates = static::query()
            ->active()
            ->orderBy('id')
            ->get();

        if ($activeTemplates->isEmpty()) {
            return $baseWithPersonalization;
        }

        $lines = [
            $baseWithPersonalization,
            '',
            '### OFFICIAL REPLY TEMPLATES & TONE EXAMPLES',
            'Mirror the exact wording, formatting, Taglish/English warmth, emoji style, and pricing structure from these official Meta Business Suite Saved Replies whenever a customer inquiry matches the trigger topic:',
        ];

        foreach ($activeTemplates as $index => $template) {
            $num = $index + 1;
            $personalizedBody = static::replaceNamePlaceholders((string) $template->template_body, $resolvedName);

            $lines[] = '';
            $lines[] = "#### Template {$num}: {$template->title}";
            $lines[] = "- **Trigger / Topic:** {$template->trigger_topic}";
            $lines[] = "- **Saved Reply Reference:**\n{$personalizedBody}";
        }

        return implode("\n", $lines);
    }
}
