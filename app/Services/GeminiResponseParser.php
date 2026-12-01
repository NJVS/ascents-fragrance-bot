<?php

namespace App\Services;

class GeminiResponseParser
{
    /**
     * Standard Gemini safety settings calibrated for customer service DMs
     * (reduces false-positive blocks on benign booking shorthand like "DP" = downpayment).
     *
     * @return array<int, array{category: string, threshold: string}>
     */
    public static function defaultSafetySettings(): array
    {
        return [
            ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_ONLY_HIGH'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_ONLY_HIGH'],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_ONLY_HIGH'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_ONLY_HIGH'],
        ];
    }

    /**
     * Merge consecutive same-role messages into valid alternating Gemini conversation turns.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    public static function mergeConsecutiveTurns(array $messages, int $limit = 10): array
    {
        $turns = [];

        foreach ($messages as $msg) {
            $text = trim((string) ($msg['content'] ?? ''));
            if ($text === '') {
                continue;
            }

            $role = ($msg['role'] ?? 'user') === 'model' ? 'model' : 'user';
            $lastIdx = count($turns) - 1;

            if ($lastIdx >= 0 && $turns[$lastIdx]['role'] === $role) {
                $turns[$lastIdx]['parts'][0]['text'] .= "\n\n".$text;
            } else {
                $turns[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        return array_slice($turns, -$limit);
    }

    /**
     * Extract all non-thought text parts from the first Gemini candidate.
     */
    public static function extractText(array $payload): string
    {
        $parts = data_get($payload, 'candidates.0.content.parts', []);

        if (! is_array($parts)) {
            return '';
        }

        $chunks = [];
        foreach ($parts as $part) {
            if (! is_array($part) || ! empty($part['thought'])) {
                continue;
            }

            $text = trim((string) ($part['text'] ?? ''));
            if ($text !== '') {
                $chunks[] = $text;
            }
        }

        return trim(implode("\n", $chunks));
    }

    /**
     * Determine whether Gemini returned empty text due to a safety/content filter block.
     */
    public static function isSafetyBlocked(array $payload): bool
    {
        $blockReason = strtoupper((string) data_get($payload, 'promptFeedback.blockReason', ''));
        if ($blockReason !== '') {
            return true;
        }

        $finishReason = strtoupper((string) data_get($payload, 'candidates.0.finishReason', ''));

        return in_array($finishReason, [
            'SAFETY',
            'PROHIBITED_CONTENT',
            'BLOCKLIST',
            'SPII',
            'RECITATION',
            'IMAGE_SAFETY',
        ], true);
    }

    /**
     * Build a concise diagnostic reason string when Gemini returns no usable text.
     */
    public static function describeEmptyReason(array $payload): string
    {
        $blockReason = trim((string) data_get($payload, 'promptFeedback.blockReason', ''));
        if ($blockReason !== '') {
            return "blockReason: {$blockReason}";
        }

        $finishReason = trim((string) data_get($payload, 'candidates.0.finishReason', ''));
        if ($finishReason !== '') {
            return "finishReason: {$finishReason}";
        }

        return 'no candidate text parts returned';
    }

    /**
     * Polite fallback message that hands the conversation to a human coordinator
     * if Gemini's safety filter triggers a false positive on a customer inquiry.
     */
    public static function safetyFallbackHandoverReply(string $customerName = 'there'): string
    {
        $resolvedName = trim($customerName) !== '' ? trim($customerName) : 'there';

        return "Hello {$resolvedName}! ✨ Let me connect you with our Booking Coordinator right away so we can assist you directly. Someone from our team will reply shortly! 🤍 [HUMAN_HANDOVER_REQUIRED]";
    }
}
