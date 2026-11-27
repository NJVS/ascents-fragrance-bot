<?php

namespace App\Livewire;

use App\Models\BotSetting;
use App\Models\ReplyTemplate;
use App\Services\GeminiResponseParser;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

    public function saveSettings(): void
    {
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
            'timestamp' => now()->format('h:i A'),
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
            $promptWithDate = "Today's Date: ".now()->format('F j, Y')."\n\n".$this->systemPrompt;
            $fullSystemInstruction = ReplyTemplate::appendActiveTemplatesToPrompt($promptWithDate, $customerName);

            // Merge consecutive model text bubbles into valid alternating turns for Gemini context
            $turns = [];
            foreach ($this->sandboxMessages as $msg) {
                if (($msg['type'] ?? 'text') !== 'text' || trim((string) ($msg['content'] ?? '')) === '') {
                    continue;
                }

                $lastIdx = count($turns) - 1;
                if ($lastIdx >= 0 && $turns[$lastIdx]['role'] === $msg['role']) {
                    $turns[$lastIdx]['parts'][0]['text'] .= "\n\n".$msg['content'];
                } else {
                    $turns[] = [
                        'role' => $msg['role'],
                        'parts' => [
                            ['text' => $msg['content']],
                        ],
                    ];
                }
            }

            $contents = array_slice($turns, -10);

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

