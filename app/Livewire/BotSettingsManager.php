<?php

namespace App\Livewire;

use App\Models\BotSetting;
use App\Models\ReplyTemplate;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class BotSettingsManager extends Component
{
    public bool $isEnabled = true;

    public string $systemPrompt = '';

    public string $modelName = 'gemini-3.5-flash-lite';

    public string $sandboxCustomerName = 'Maria';

    public string $sandboxPrompt = '';

    public ?string $sandboxResponse = null;

    public ?string $sandboxError = null;

    public bool $sandboxHandoverTriggered = false;

    public bool $sandboxImagesTriggered = false;

    public ?string $statusMessage = null;

    public function mount(): void
    {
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
        $this->statusMessage = 'System prompt updated with extracted Tone & FAQ Ruleset!';
    }

    public function toggleBotStatus(): void
    {
        $this->isEnabled = ! $this->isEnabled;

        $settings = BotSetting::current();
        $settings->update([
            'is_enabled' => $this->isEnabled,
        ]);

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

        $this->statusMessage = 'System prompt & model settings saved successfully.';
    }

    public function testPrompt(): void
    {
        $this->validate([
            'sandboxPrompt' => ['required', 'string', 'min:2', 'max:2000'],
            'systemPrompt' => ['required', 'string', 'min:10'],
        ]);

        $this->sandboxResponse = null;
        $this->sandboxError = null;
        $this->sandboxHandoverTriggered = false;
        $this->sandboxImagesTriggered = false;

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

            $response = Http::timeout(25)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $fullSystemInstruction],
                        ],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $this->sandboxPrompt],
                            ],
                        ],
                    ],
                ]
            );

            if (! $response->successful()) {
                $errorMessage = data_get($response->json(), 'error.message', $response->body());
                $this->sandboxError = "Gemini API Error ({$response->status()}): {$errorMessage}";

                return;
            }

            $reply = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));

            if ($reply === '') {
                $this->sandboxError = 'Gemini returned an empty response.';

                return;
            }

            $reply = ReplyTemplate::replaceNamePlaceholders($reply, $customerName);

            $this->sandboxHandoverTriggered = str_contains($reply, '[HUMAN_HANDOVER_REQUIRED]');
            $this->sandboxImagesTriggered = str_contains($reply, '[SEND_PACKAGE_IMAGES]');
            $this->sandboxResponse = $reply;
        } catch (Throwable $e) {
            $this->sandboxError = 'Request failed: '.$e->getMessage();
        }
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

