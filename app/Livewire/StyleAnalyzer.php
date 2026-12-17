<?php

namespace App\Livewire;

use App\Models\BotSetting;
use App\Services\GeminiResponseParser;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class StyleAnalyzer extends Component
{
    use WithFileUploads;

    public string $rawConversationLogs = '';

    public $jsonExportFile = null;

    public ?string $extractedRuleset = null;

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public function updatedJsonExportFile(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $this->validate([
            'jsonExportFile' => ['required', 'file', 'max:5120'],
        ]);

        try {
            $contents = file_get_contents($this->jsonExportFile->getRealPath());
            $decoded = json_decode((string) $contents, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->rawConversationLogs = $this->formatMetaJsonToTranscript($decoded);
                $this->successMessage = 'Meta JSON message export parsed and loaded into the analyzer.';
            } else {
                $this->rawConversationLogs = trim((string) $contents);
                $this->successMessage = 'Text transcript file loaded into the analyzer.';
            }
        } catch (Throwable $e) {
            $this->errorMessage = 'Could not read uploaded file: '.$e->getMessage();
        }
    }

    /**
     * Fetch recent threads from Meta Graph API:
     * GET https://graph.facebook.com/v21.0/me/conversations?fields=messages{message,from,created_time}
     */
    public function fetchFromMetaGraphApi(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $pageAccessToken = config('services.meta.page_access_token');

        if (empty($pageAccessToken) || $pageAccessToken === 'your_meta_page_access_token_here') {
            $this->errorMessage = 'META_PAGE_ACCESS_TOKEN is not configured in .env yet. Add your Page Access Token or paste/upload past conversations below.';

            return;
        }

        try {
            $graphVersion = (string) config('services.meta.graph_version', 'v21.0');
            $response = Http::withToken($pageAccessToken)
                ->timeout(20)
                ->get("https://graph.facebook.com/{$graphVersion}/me/conversations", [
                    'fields' => 'messages{message,from,created_time}',
                ]);

            if (! $response->successful()) {
                $graphError = data_get($response->json(), 'error.message', $response->body());
                $this->errorMessage = "Meta Graph API Error ({$response->status()}): {$graphError}";

                return;
            }

            $payload = $response->json();
            $transcript = $this->formatMetaJsonToTranscript(is_array($payload) ? $payload : []);

            if (trim($transcript) === '') {
                $this->errorMessage = 'No text messages were found in the recent Meta Graph API conversation threads.';

                return;
            }

            $this->rawConversationLogs = $transcript;
            $this->successMessage = 'Successfully fetched recent conversation threads from Meta Graph API v21.0!';
        } catch (Throwable $e) {
            $this->errorMessage = 'Failed to fetch from Meta Graph API: '.$e->getMessage();
        }
    }

    public function loadSamplePastChats(): void
    {
        $this->errorMessage = null;
        $this->rawConversationLogs = <<<'LOGS'
[Thread #1 - Messenger Wedding Inquiry]
Customer: Hi sis! Hm po perfume bar and home spray bar nyo for 100 pax wedding this December?
áscents FRAGRANCE: Hello Maria! ✨ Congratulations on your upcoming wedding! 🤍
For **100 pax**, here are our official packages:
✨ **PERFUME BAR (100 Pax - 25% Oil-Based in Spray Glass Bottles):**
• **Classic (5ml):** ₱10,500.00
• **Premium (10ml):** ₱11,000.00
• **Grand (30ml):** ₱16,300.00 *(with Free Organza Pouch)*

🌿 **HOME SPRAY BAR (100 Pax - 50ml):**
• **Deluxe (50ml):** ₱14,500.00 *(with Free Organza Pouch; +₱20/pax for Chanel Glass Bottle upgrade)*

Kasama na po dito ang 2–4 hours thematic bar set-up, personalized bottle labels & claiming stubs, fragrance bar attendants, and 2 extra souvenirs for the celebrant/s! Plus **₱500 OFF** for 3 months+ early booking! ✨
May I know your exact wedding date and venue po so we can check our calendar? 🌿🤍

Customer: Dec 18 po! Anong scents po meron kayo?
áscents FRAGRANCE: Yay, available pa po ang December 18, Maria! ✨ Here are our Best Seller Scents:
🕺 **Perfume For Men:** Lacoste Red, Bvlgari Extreme, 1 Million Paco Rabanne, Acqua Di Gio, Versace Eros
💃 **Perfume For Women:** Lanvin Eclat D'Arpege, Bvlgari Amethyste, Jo Malone Peony & Blush, Chanel No. 5, Ariana Grande Cloud
🏡 **50ml Home Spray Scents:** Sakura Blossom, Vanilla, Powder Fresh, Fresh Bamboo, Cucumber Melon, Lavender
To secure your date, we require a **50% downpayment** po. Would you like us to reserve Dec 18 for you, Maria? 🤍
LOGS;
        $this->successMessage = 'Loaded sample áscents FRAGRANCE Meta Business Suite conversation logs.';
    }

    /**
     * Send conversation logs to Gemini to extract a structured "Tone & FAQ Ruleset".
     */
    public function analyzeStyle(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $this->validate([
            'rawConversationLogs' => ['required', 'string', 'min:20'],
        ]);

        $apiKey = config('services.gemini.api_key');
        $settings = BotSetting::current();
        $modelName = $settings->model_name ?: config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (empty($apiKey) || $apiKey === 'your_gemini_api_key_here') {
            $this->errorMessage = 'GEMINI_API_KEY is not configured in .env yet. Please set a valid Gemini API key to run the AI Style Extractor.';

            return;
        }

        $analyzerSystemPrompt = <<<'PROMPT'
You are an expert AI Prompt Engineer and Brand Voice Analyst for "áscents FRAGRANCE" (an event custom perfume & homespray booth service).
Analyze the provided real Meta Business Suite (Facebook Messenger & Instagram DM) conversation logs between the business owner and customers.

Extract and output a clean, ready-to-use Markdown section titled:
`### EXTRACTED TONE & FAQ RULESET (FROM PAST CHATS)`

Your output MUST cover:
1. **Greetings & Terms of Endearment:** How the owner greets clients and closes messages.
2. **Tone & Language Mix (Taglish / English Phrasing):** How Tagalog and English ("po", warm conversational Taglish vs. polished English) are blended naturally.
3. **Emoji & Formatting Signature:** Exact emojis used, bullet styles, and paragraph spacing.
4. **Pricing, Package & Scent Recommendation Style:** How packages, inclusions, and scent accords are presented and upsold.
5. **Extracted FAQ & Booking Objection Handlers:** Recurring Q&As and how the owner transitions clients toward locking in their event date / paying the reservation deposit.
PROMPT;

        try {
            $response = Http::timeout(30)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $analyzerSystemPrompt],
                        ],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                [
                                    'text' => "Analyze these past Meta Business Suite conversations and generate the structured Tone & FAQ Ruleset:\n\n".$this->rawConversationLogs,
                                ],
                            ],
                        ],
                    ],
                    'safetySettings' => GeminiResponseParser::defaultSafetySettings(),
                ]
            );

            if (! $response->successful()) {
                $err = data_get($response->json(), 'error.message', $response->body());
                $this->errorMessage = "Gemini API Error ({$response->status()}): {$err}";

                return;
            }

            $payload = is_array($response->json()) ? $response->json() : [];
            $extracted = GeminiResponseParser::extractText($payload);

            if ($extracted === '') {
                $reason = GeminiResponseParser::describeEmptyReason($payload);
                $this->errorMessage = "Gemini returned an empty analysis ({$reason}).";

                return;
            }

            $this->extractedRuleset = $extracted;
            $this->successMessage = 'Writing style & FAQ ruleset extracted! Review below and one-click save to your System Prompt.';
        } catch (Throwable $e) {
            $this->errorMessage = 'Style analysis request failed: '.$e->getMessage();
        }
    }

    /**
     * One-click save the extracted Tone & FAQ Ruleset into bot_settings.system_prompt (Admin only).
     */
    public function saveRulesetToSystemPrompt(string $mode = 'append'): void
    {
        if (auth()->user()?->role !== 'admin') {
            $this->errorMessage = 'Only administrators can update the System Prompt.';

            return;
        }

        $this->validate([
            'extractedRuleset' => ['required', 'string', 'min:10'],
        ]);

        $settings = BotSetting::current();

        if ($mode === 'replace') {
            $newPrompt = trim((string) $this->extractedRuleset);
        } else {
            $newPrompt = rtrim((string) $settings->system_prompt)."\n\n".trim((string) $this->extractedRuleset);
        }

        $settings->update([
            'system_prompt' => $newPrompt,
        ]);

        $this->dispatch('system-prompt-updated');
        $this->successMessage = $mode === 'replace'
            ? 'System prompt replaced with the extracted Tone & FAQ Ruleset!'
            : 'Extracted Tone & FAQ Ruleset appended to bot_settings.system_prompt!';
    }

    /**
     * Parse either Meta Graph API conversations JSON or Meta Business Suite downloadable JSON export.
     */
    private function formatMetaJsonToTranscript(array $data): string
    {
        $lines = [];

        // Format 1: Graph API /v21.0/me/conversations?fields=messages{message,from,created_time}
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $threadIndex => $thread) {
                $messages = data_get($thread, 'messages.data', []);
                if (! is_array($messages) || empty($messages)) {
                    continue;
                }

                $lines[] = '[Thread #'.($threadIndex + 1).']';
                foreach (array_reverse($messages) as $msg) {
                    $text = trim((string) ($msg['message'] ?? ''));
                    if ($text === '') {
                        continue;
                    }
                    $sender = $msg['from']['name'] ?? $msg['from']['id'] ?? 'Participant';
                    $lines[] = "{$sender}: {$text}";
                }
                $lines[] = '';
            }
        }

        // Format 2: Meta Business Suite / Facebook Download Your Information JSON export {"messages": [...]}
        if (empty($lines) && isset($data['messages']) && is_array($data['messages'])) {
            $lines[] = '[Imported Meta JSON Thread]';
            foreach (array_reverse($data['messages']) as $msg) {
                $text = trim((string) ($msg['content'] ?? $msg['message'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $sender = $msg['sender_name'] ?? data_get($msg, 'from.name', 'Participant');
                $lines[] = "{$sender}: {$text}";
            }
        }

        return empty($lines)
            ? json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : implode("\n", $lines);
    }

    public function render()
    {
        return view('livewire.style-analyzer', [
            'isAdmin' => auth()->user()?->role === 'admin',
        ]);
    }
}

