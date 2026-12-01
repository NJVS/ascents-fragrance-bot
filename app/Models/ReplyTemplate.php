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
        $todayDateLine = "Today's Date: ".now('Asia/Manila')->format('F j, Y');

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
            'Use these saved replies as tone and pricing references while strictly keeping replies concise, plain-text (NO * asterisks), hiding prices until BOTH pax and bottle mL/package are known, and mentioning the early bird discount ONLY if the client date qualifies (3+ months away):',
        ];

        foreach ($activeTemplates as $index => $template) {
            $num = $index + 1;
            $personalizedBody = static::replaceNamePlaceholders((string) $template->template_body, $resolvedName);

            $lines[] = '';
            $lines[] = "#### Template {$num}: {$template->title}";
            $lines[] = "- Trigger / Topic: {$template->trigger_topic}";
            $lines[] = "- Saved Reply Reference:\n{$personalizedBody}";
        }

        return implode("\n", $lines);
    }

    /**
     * Map single-image reply segment types to their package image filenames, labels, and alt text.
     *
     * @return array<string, array{file: string, alt: string, label: string, tag: string}>
     */
    public static function singleImageAssetMap(): array
    {
        return [
            'catalog_cover' => [
                'tag' => '[SEND_CATALOG_COVER]',
                'file' => 'catalogue-cover.jpg',
                'alt' => 'Perfume Bar for Events Catalogue Cover',
                'label' => 'Sent Catalog Cover image',
            ],
            'scents_image' => [
                'tag' => '[SEND_SCENTS_IMAGE]',
                'file' => 'best-seller-scents.jpg',
                'alt' => 'áscents FRAGRANCE Best Seller Scents Menu',
                'label' => 'Sent Best Seller Scents image',
            ],
            'bottle_5ml' => [
                'tag' => '[SEND_BOTTLE_5ML]',
                'file' => 'bottle-5ml.jpg',
                'alt' => 'Classic 5ml Spray Glass Bottle Sample',
                'label' => 'Sent Classic 5ml Bottle sample image',
            ],
            'bottle_10ml' => [
                'tag' => '[SEND_BOTTLE_10ML]',
                'file' => 'bottle-10ml.jpg',
                'alt' => 'Premium 10ml Spray Glass Bottle Sample',
                'label' => 'Sent Premium 10ml Bottle sample image',
            ],
            'bottle_30ml' => [
                'tag' => '[SEND_BOTTLE_30ML]',
                'file' => 'bottle-30ml.jpg',
                'alt' => 'Grand 30ml Spray Glass Bottle Sample',
                'label' => 'Sent Grand 30ml Bottle sample image',
            ],
            'bottle_50ml' => [
                'tag' => '[SEND_BOTTLE_50ML]',
                'file' => 'bottle-50ml.jpg',
                'alt' => '50ml Home Spray Bottle Sample',
                'label' => 'Sent 50ml Home Spray Bottle sample image',
            ],
            'bottle_showcase' => [
                'tag' => '[SEND_BOTTLE_SHOWCASE]',
                'file' => 'bottle-showcase.jpg',
                'alt' => 'áscents FRAGRANCE Bottle Showcase',
                'label' => 'Sent Bottle Showcase image',
            ],
            'booth_dimensions' => [
                'tag' => '[SEND_BOOTH_DIMENSIONS]',
                'file' => 'booth-dimensions.jpg',
                'alt' => 'áscents FRAGRANCE Scent Bar Cart Dimensions (4 ft x 2 ft x 3 ft)',
                'label' => 'Sent Booth Dimensions diagram',
            ],
        ];
    }

    /**
     * Check whether a raw model reply contains any image-sending marker tag.
     */
    public static function hasImageTag(string $rawReply): bool
    {
        if (stripos($rawReply, '[SEND_PACKAGE_IMAGES]') !== false) {
            return true;
        }

        foreach (static::singleImageAssetMap() as $config) {
            if (stripos($rawReply, $config['tag']) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse a raw AI reply into an ordered sequence of chat bubbles and image attachments.
     *
     * @return array<int, array{type: string, content?: string}>
     */
    public static function parseReplySegments(string $rawReply): array
    {
        $clean = str_replace('[HUMAN_HANDOVER_REQUIRED]', '', $rawReply);
        $singleMap = static::singleImageAssetMap();
        $tagToType = [];
        $escapedTags = ['\[NEXT_CHAT\]', '\[SEND_PACKAGE_IMAGES\]'];

        foreach ($singleMap as $type => $config) {
            $tagToType[strtoupper($config['tag'])] = $type;
            $escapedTags[] = preg_quote($config['tag'], '/');
        }

        $tokens = preg_split(
            '/('.implode('|', $escapedTags).')/i',
            $clean,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        ) ?: [];

        $hasExplicitCatalogTag = (bool) preg_match('/\[SEND_CATALOG_COVER\]/i', $clean);
        $segments = [];

        foreach ($tokens as $token) {
            $upper = strtoupper(trim($token));

            if ($upper === '[NEXT_CHAT]') {
                continue;
            }

            if (isset($tagToType[$upper])) {
                $segments[] = ['type' => $tagToType[$upper]];
                continue;
            }

            if ($upper === '[SEND_PACKAGE_IMAGES]') {
                if (! $hasExplicitCatalogTag) {
                    $segments[] = ['type' => 'catalog_cover'];
                }
                $segments[] = ['type' => 'package_images'];
                continue;
            }

            $text = trim($token);
            if ($text !== '') {
                $segments[] = [
                    'type' => 'text',
                    'content' => $text,
                ];
            }
        }

        return $segments;
    }
}
