<?php

namespace App\Livewire;

use App\Models\ReplyTemplate;
use Database\Seeders\ReplyTemplateSeeder;
use Livewire\Component;

class TemplateManager extends Component
{
    public ?int $editingId = null;

    public string $title = '';

    public string $triggerTopic = '';

    public string $templateBody = '';

    public bool $isActive = true;

    public bool $showForm = false;

    public bool $showPreviewModal = false;

    public bool $showBulkImportModal = false;

    public string $bulkImportText = '';

    public ?string $flashMessage = null;

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'triggerTopic' => ['required', 'string', 'max:1000'],
            'templateBody' => ['required', 'string', 'min:5'],
            'isActive' => ['boolean'],
        ];
    }

    protected function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function openCreateForm(): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can create or edit Saved Reply templates.';

            return;
        }

        $this->resetForm();
        $this->showForm = true;
    }

    public function openBulkImportModal(): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can import Saved Reply templates.';

            return;
        }

        $this->resetValidation();
        $this->showBulkImportModal = true;
    }

    public function closeBulkImportModal(): void
    {
        $this->showBulkImportModal = false;
        $this->bulkImportText = '';
        $this->resetValidation();
    }

    public function loadSampleBulkImport(): void
    {
        $this->bulkImportText = <<<'BULK'
Transportation Fee & Free Transpo Promo | When client asks about transportation fee or delivery charge | Hello {name}! ✨ Our transportation fee is fixed at ₱1,500 and may increase depending on venue location. Note: 200pax+ packages include FREE Transportation! May we know your exact venue location, {name}? 🤍
Early Bird ₱500 OFF Promo | When client asks for discounts or promos | Hello {name}! ✨ We have a ₱500 OFF promo for Early Bookings made 3 months or more before your event date! 🌿
Home Spray Chanel Glass Bottle Upgrade | When client asks about bottle upgrades for the 50ml Home Spray Bar | Hello {name}! ✨ Our 50ml Home Spray Bar comes in 50ml white-cap spray plastic bottles with free organza pouches, and you can upgrade to our luxury Chanel Glass Bottle for only +₱20/pax! 🤍
BULK;
    }

    /**
     * Parse and import multiple saved replies in `title | trigger_keyword | content` format.
     */
    public function processBulkImport(): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can import Saved Reply templates.';

            return;
        }

        $this->validate([
            'bulkImportText' => ['required', 'string', 'min:10'],
        ]);

        $rawLines = preg_split('/\r\n|\r|\n/', trim($this->bulkImportText)) ?: [];
        $parsedItems = [];
        $currentIndex = -1;

        foreach ($rawLines as $line) {
            $trimmedLine = trim($line);

            if ($trimmedLine === '' || $trimmedLine === '---') {
                continue;
            }

            // Check if this line starts a new `title | trigger_keyword | content` entry
            $parts = explode('|', $line, 3);
            if (count($parts) === 3 && trim($parts[0]) !== '' && trim($parts[1]) !== '') {
                $currentIndex++;
                $parsedItems[$currentIndex] = [
                    'title' => trim($parts[0]),
                    'trigger_topic' => trim($parts[1]),
                    'template_body' => str_replace('\n', "\n", trim($parts[2])),
                    'is_active' => true,
                ];
            } elseif ($currentIndex >= 0) {
                // Multi-line continuation of the current template's content body
                $parsedItems[$currentIndex]['template_body'] .= "\n".str_replace('\n', "\n", rtrim($line));
            }
        }

        if (empty($parsedItems)) {
            $this->addError('bulkImportText', 'Could not parse any rows. Please use the format: title | trigger_keyword | content');

            return;
        }

        $importedCount = 0;
        foreach ($parsedItems as $item) {
            if ($item['template_body'] === '') {
                continue;
            }

            ReplyTemplate::updateOrCreate(
                ['title' => $item['title']],
                $item
            );
            $importedCount++;
        }

        $this->closeBulkImportModal();
        $this->flashMessage = "Successfully bulk-imported {$importedCount} saved reply ".($importedCount === 1 ? 'template' : 'templates').'!';
    }

    public function seedStandardTemplates(): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can seed Saved Reply templates.';

            return;
        }

        app(ReplyTemplateSeeder::class)->run();
        $this->flashMessage = 'Seeded standard áscents FRAGRANCE booth packages, pricing & scent accord templates (with {name} placeholders).';
    }

    public function editTemplate(int $id): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can edit Saved Reply templates.';

            return;
        }

        $template = ReplyTemplate::findOrFail($id);

        $this->editingId = $template->id;
        $this->title = $template->title;
        $this->triggerTopic = $template->trigger_topic;
        $this->templateBody = $template->template_body;
        $this->isActive = (bool) $template->is_active;
        $this->showForm = true;
    }

    public function saveTemplate(): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can save Saved Reply templates.';

            return;
        }

        $validated = $this->validate();

        $payload = [
            'title' => $validated['title'],
            'trigger_topic' => $validated['triggerTopic'],
            'template_body' => $validated['templateBody'],
            'is_active' => $validated['isActive'],
        ];

        if ($this->editingId) {
            $template = ReplyTemplate::findOrFail($this->editingId);
            $template->update($payload);
            $this->flashMessage = "Saved reply template \"{$template->title}\" updated.";
        } else {
            $template = ReplyTemplate::create($payload);
            $this->flashMessage = "Saved reply template \"{$template->title}\" added to knowledge base.";
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can mute or activate Saved Reply templates.';

            return;
        }

        $template = ReplyTemplate::findOrFail($id);
        $template->update([
            'is_active' => ! $template->is_active,
        ]);

        $this->flashMessage = $template->is_active
            ? "Template \"{$template->title}\" activated for Gemini systemInstruction."
            : "Template \"{$template->title}\" muted.";
    }

    public function deleteTemplate(int $id): void
    {
        if (! $this->isAdmin()) {
            $this->flashMessage = 'Only administrators can delete Saved Reply templates.';

            return;
        }

        $template = ReplyTemplate::findOrFail($id);
        $deletedTitle = $template->title;
        $template->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->flashMessage = "Template \"{$deletedTitle}\" deleted.";
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->triggerTopic = '';
        $this->templateBody = '';
        $this->isActive = true;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render()
    {
        $templates = ReplyTemplate::orderByDesc('is_active')
            ->latest('id')
            ->get();

        return view('livewire.template-manager', [
            'templates' => $templates,
            'activeCount' => $templates->where('is_active', true)->count(),
            'compiledSection' => ReplyTemplate::appendActiveTemplatesToPrompt('', 'Maria'),
            'isAdmin' => $this->isAdmin(),
        ]);
    }
}
