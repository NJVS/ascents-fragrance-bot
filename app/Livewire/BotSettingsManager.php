<?php

namespace App\Livewire;

use App\Models\BotSetting;
use App\Models\ReplyTemplate;
use App\Services\GeminiResponseParser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class BotSettingsManager extends Component
{
    public string $mode = 'full';

    public bool $isEnabled = true;

    public string $systemPrompt = '';

    public string $modelName = 'gemini-3.5-flash-lite';

    public string $sandboxCustomerName = 'Maria';

    public string $sandboxPrompt = '';

    /**
     * Multi-turn simulated conversation history for the Test Prompt Sandbox.
     *
     * @var array<int, array{role: string, content: string, timestamp: string, has_images: bool, handover_triggered: bool}>
     */
    public array $sandboxMessages = [];

    public bool $sandboxHumanTakeover = false;

    public ?string $sandboxResponse = null;

    public ?string $sandboxError = null;

    public bool $sandboxHandoverTriggered = false;

    public bool $sandboxImagesTriggered = false;

    public bool $showToggleConfirmModal = false;

    public ?string $statusMessage = null;

    public function mount(string $mode = 'full'): void
    {
        $this->mode = in_array($mode, ['full', 'kill-switch', 'prompt', 'sandbox'], true) ? $mode : 'full';

        $settings = BotSetting::current();

        $this->isEnabled = (bool) $settings->is_enabled;
        $this->systemPrompt = (string) $settings->system_prompt;
        $this->modelName = (string) ($settings->model_name ?: 'gemini-3.5-flash-lite');
    }

    #[On('system-prompt-updated')]
    public function refreshSystemPrompt(): void
    {
        $settings = BotSetting::current()->fresh();
        $this->systemPrompt = (string) $settings->system_prompt;
        $this->modelName = (string) ($settings->model_name ?: 'gemini-3.5-flash-lite');
        $this->statusMessage = 'System prompt updated with extracted Tone & FAQ Ruleset!';
    }

    #[On('bot-status-updated')]
    public function refreshBotStatus(): void
    {
        $this->isEnabled = (bool) BotSetting::current()->fresh()->is_enabled;
    }

    public function requestToggleConfirmation(): void
    {
        $this->showToggleConfirmModal = true;
    }

    public function cancelToggleConfirmation(): void
    {
        $this->showToggleConfirmModal = false;
    }

    public function confirmToggleBotStatus(): void
    {
        $this->toggleBotStatus();
        $this->showToggleConfirmModal = false;
    }

    public function toggleBotStatus(): void
    {
        $this->isEnabled = ! $this->isEnabled;

        $settings = BotSetting::current();
        $settings->update([
            'is_enabled' => $this->isEnabled,
        ]);

        $this->dispatch('bot-status-updated');

        $this->statusMessage = $this->isEnabled
            ? 'Global AI Auto-Responder is now ACTIVE.'
            : 'Global AI Auto-Responder is now PAUSED (Kill-Switch Engaged).';
    }

    public function updatedIsEnabled(bool $value): void
    {
        $settings = BotSetting::current();
        $settings->update([
            'is_enabled' => $value,
        ]);

        $this->dispatch('bot-status-updated');

        $this->statusMessage = $value
            ? 'Global AI Auto-Responder is now ACTIVE.'
            : 'Global AI Auto-Responder is now PAUSED (Kill-Switch Engaged).';
    }

    #[Computed]
    public function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    /**
     * Return available chat-capable Gemini models (live-fetched from /v1beta/models and cached 6h,
     * with a safe curated fallback list and guaranteed inclusion of the currently saved model).
     *
     * @return array<string, string>
     */
    #[Computed]
    public function availableModels(): array
    {
        $models = Cache::remember('gemini_available_chat_models', now()->addHours(6), function (): array {
            $fetched = $this->fetchGeminiChatModels();

            return ! empty($fetched) ? $fetched : $this->fallbackGeminiModels();
        });

        $current = trim($this->modelName);
        if ($current !== '' && ! isset($models[$current])) {
            $models = [$current => $current] + $models;
        }

        return $models;
    }

    public function refreshAvailableModels(): void
    {
        if (! $this->isAdmin) {
            return;
        }

        Cache::forget('gemini_available_chat_models');
        unset($this->availableModels);
        $this->statusMessage = 'Refreshed available Gemini models list.';
    }

    public function saveSettings(): void
    {
        if (! $this->isAdmin) {
            $settings = BotSetting::current();
            $this->systemPrompt = (string) $settings->system_prompt;
            $this->modelName = (string) ($settings->model_name ?: 'gemini-3.5-flash-lite');
            $this->addError('systemPrompt', 'Only administrators can edit Brand Persona & Concierge Rules or change the Gemini Model.');

            return;
        }

        $validated = $this->validate([
            'isEnabled' => ['required', 'boolean'],
            'systemPrompt' => ['required', 'string', 'min:10'],
            'modelName' => ['required', 'string', 'max:100'],
        ]);

        $settings = BotSetting::current();
        $settings->update([
            'is_enabled' => $validated['isEnabled'],
            'system_prompt' => $validated['systemPrompt'],
            'model_name' => $validated['modelName'],
        ]);

        $this->dispatch('system-prompt-updated');
        $this->statusMessage = 'System prompt & model settings saved successfully.';
    }

    /**
     * @return array<string, string>
     */
    protected function fetchGeminiChatModels(): array
    {
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        if ($apiKey === '' || $apiKey === 'your_gemini_api_key_here') {
            return [];
        }

        try {
            $response = Http::timeout(8)->get('https://generativelanguage.googleapis.com/v1beta/models', [
                'key' => $apiKey,
                'pageSize' => 100,
            ]);

            if (! $response->successful()) {
                return [];
            }

            $excludedFragments = [
                '-tts',
                '-image',
                'nano-banana',
                'transcribe',
                'robotics',
                'computer-use',
                'customtools',
                'omni',
                'embedding',
                'aqa',
            ];

            $models = [];
            foreach ($response->json('models', []) as $model) {
                if (! is_array($model)) {
                    continue;
                }

                $methods = $model['supportedGenerationMethods'] ?? [];
                if (! is_array($methods) || ! in_array('generateContent', $methods, true)) {
                    continue;
                }

                $id = str_replace('models/', '', trim((string) ($model['name'] ?? '')));
                if ($id === '' || ! str_starts_with($id, 'gemini-')) {
                    continue;
                }

                $lower = mb_strtolower($id);
                $skip = false;
                foreach ($excludedFragments as $fragment) {
                    if (str_contains($lower, $fragment)) {
                        $skip = true;
                        break;
                    }
                }
                if ($skip) {
                    continue;
                }

                $displayName = trim((string) ($model['displayName'] ?? ''));
                $models[$id] = $displayName !== '' ? "{$displayName} ({$id})" : $id;
            }

            return $models;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, string>
     */
    protected function fallbackGeminiModels(): array
    {
        return [
            'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash Lite (gemini-3.5-flash-lite)',
            'gemini-3.5-flash' => 'Gemini 3.5 Flash (gemini-3.5-flash)',
            'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash Lite (gemini-3.1-flash-lite)',
            'gemini-3.1-pro-preview' => 'Gemini 3.1 Pro Preview (gemini-3.1-pro-preview)',
            'gemini-2.5-flash-lite' => 'Gemini 2.5 Flash-Lite (gemini-2.5-flash-lite)',
            'gemini-2.5-flash' => 'Gemini 2.5 Flash (gemini-2.5-flash)',
            'gemini-2.5-pro' => 'Gemini 2.5 Pro (gemini-2.5-pro)',
            'gemini-flash-lite-latest' => 'Gemini Flash-Lite Latest (gemini-flash-lite-latest)',
            'gemini-flash-latest' => 'Gemini Flash Latest (gemini-flash-latest)',
        ];
    }

    public function testPrompt(): void
    {
        $this->validate([
            'sandboxPrompt' => ['required', 'string', 'min:2', 'max:2000'],
            'systemPrompt' => ['required', 'string', 'min:10'],
        ]);

        $userMessage = trim($this->sandboxPrompt);

        $this->sandboxResponse = null;
        $this->sandboxError = null;
        $this->sandboxHandoverTriggered = false;
        $this->sandboxImagesTriggered = false;

        // Append the simulated customer's message to the test thread
        $this->sandboxMessages[] = [
            'role' => 'user',
            'type' => 'text',
            'content' => $userMessage,
            'timestamp' => now('Asia/Manila')->format('h:i A'),
            'handover_triggered' => false,
        ];

        $this->sandboxPrompt = '';

        // Simulate real webhook suppression when Global Kill-Switch or Human Takeover is active
        if (! $this->isEnabled) {
            $this->sandboxError = 'Global AI Auto-Responder kill-switch is ON — customer message logged, AI did not auto-reply.';

            return;
        }

        if ($this->sandboxHumanTakeover) {
            $this->sandboxError = 'Human Takeover is active on this test thread — AI did not auto-reply. Click "Resume AI" or Reset Chat to continue testing.';

            return;
        }

        $apiKey = config('services.gemini.api_key');
        $model = $this->modelName ?: config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (empty($apiKey) || $apiKey === 'your_gemini_api_key_here') {
            $this->sandboxError = 'GEMINI_API_KEY is not configured in your .env file yet. Please add a valid Gemini API key to test live Gemini responses.';

            return;
        }

        try {
            $customerName = trim($this->sandboxCustomerName) !== '' ? trim($this->sandboxCustomerName) : 'there';
            $fullSystemInstruction = ReplyTemplate::appendActiveTemplatesToPrompt($this->systemPrompt, $customerName);

            $textMessages = array_values(array_filter(
                $this->sandboxMessages,
                fn (array $msg) => ($msg['type'] ?? 'text') === 'text'
            ));
            $contents = GeminiResponseParser::mergeConsecutiveTurns($textMessages, 10);

            $response = Http::timeout(25)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $fullSystemInstruction],
                        ],
                    ],
                    'contents' => $contents,
                    'safetySettings' => GeminiResponseParser::defaultSafetySettings(),
                ]
            );

            if (! $response->successful()) {
                $errorMessage = data_get($response->json(), 'error.message', $response->body());
                $this->sandboxError = "Gemini API Error ({$response->status()}): {$errorMessage}";

                return;
            }

            $payload = is_array($response->json()) ? $response->json() : [];
            $reply = GeminiResponseParser::extractText($payload);

            if ($reply === '') {
                $reason = GeminiResponseParser::describeEmptyReason($payload);
                Log::warning('Gemini returned empty text in Test Prompt Sandbox.', [
                    'model' => $model,
                    'reason' => $reason,
                ]);

                if (GeminiResponseParser::isSafetyBlocked($payload)) {
                    $reply = GeminiResponseParser::safetyFallbackHandoverReply($customerName);
                    $this->sandboxError = "Gemini safety filter triggered ({$reason}) — fell back to Human Takeover handover reply.";
                } else {
                    $this->sandboxError = "Gemini returned an empty response ({$reason}).";

                    return;
                }
            }

            $reply = ReplyTemplate::replaceNamePlaceholders($reply, $customerName);

            $handoverTriggered = str_contains($reply, '[HUMAN_HANDOVER_REQUIRED]');
            $imagesTriggered = ReplyTemplate::hasImageTag($reply);

            if ($handoverTriggered) {
                $this->sandboxHumanTakeover = true;
            }

            $this->sandboxHandoverTriggered = $handoverTriggered;
            $this->sandboxImagesTriggered = $imagesTriggered;
            $this->sandboxResponse = $reply;

            $segments = ReplyTemplate::parseReplySegments($reply);
            $timestamp = now()->format('h:i A');

            if (empty($segments)) {
                $this->sandboxMessages[] = [
                    'role' => 'model',
                    'type' => 'text',
                    'content' => trim(str_replace('[HUMAN_HANDOVER_REQUIRED]', '', $reply)),
                    'timestamp' => $timestamp,
                    'handover_triggered' => $handoverTriggered,
                ];
            } else {
                $lastSegIdx = count($segments) - 1;
                foreach ($segments as $segIdx => $segment) {
                    $this->sandboxMessages[] = [
                        'role' => 'model',
                        'type' => $segment['type'],
                        'content' => $segment['content'] ?? '',
                        'timestamp' => $timestamp,
                        'handover_triggered' => $handoverTriggered && $segIdx === $lastSegIdx,
                    ];
                }
            }
        } catch (Throwable $e) {
            $this->sandboxError = 'Request failed: '.$e->getMessage();
        }
    }

    public function toggleSandboxHumanTakeover(): void
    {
        $this->sandboxHumanTakeover = ! $this->sandboxHumanTakeover;
        $this->sandboxError = null;
    }

    public function resetSandbox(): void
    {
        $this->sandboxMessages = [];
        $this->sandboxHumanTakeover = false;
        $this->sandboxPrompt = '';
        $this->sandboxResponse = null;
        $this->sandboxError = null;
        $this->sandboxHandoverTriggered = false;
        $this->sandboxImagesTriggered = false;
        $this->resetValidation(['sandboxPrompt']);
    }

    public function fillSampleQuestion(string $question): void
    {
        $this->sandboxPrompt = $question;
    }

    public function render()
    {
        return view('livewire.bot-settings-manager');
    }
}

