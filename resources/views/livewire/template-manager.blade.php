<section
    x-data="{
        query: '',
        statusFilter: 'all',
        copiedId: null,
        matches(title, trigger, body, isActive) {
            if (this.statusFilter === 'active' && !isActive) return false;
            if (this.statusFilter === 'muted' && isActive) return false;
            const q = this.query.trim().toLowerCase();
            if (!q) return true;
            return (title + ' ' + trigger + ' ' + body).toLowerCase().includes(q);
        },
        copyReply(id, text) {
            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(text).catch(() => {});
            }
            this.copiedId = id;
            setTimeout(() => {
                if (this.copiedId === id) this.copiedId = null;
            }, 1400);
        }
    }"
    aria-labelledby="templates-heading"
    class="bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex flex-col"
>
    <!-- Top Toolbar -->
    <div class="px-4 sm:px-6 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="templates-heading" class="font-display text-xl font-semibold text-on-surface tracking-tight">
                Saved Replies &amp; Templates
            </h2>
            <span role="status" class="inline-flex items-center px-3 py-1 rounded-full bg-surface-container border border-outline-variant font-mono text-xs font-medium text-on-surface-variant tabular-nums">
                {{ $activeCount }} Active in Prompt
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="$toggle('showPreviewModal')"
                aria-expanded="{{ $showPreviewModal ? 'true' : 'false' }}"
                aria-controls="compiled-templates-preview"
                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl bg-surface-card border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container transition cursor-pointer"
            >
                {{ $showPreviewModal ? 'Hide Preview' : 'Preview Injected' }}
            </button>

            @if($isAdmin)
                <button
                    type="button"
                    wire:click="openBulkImportModal"
                    class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl bg-surface-card border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container transition cursor-pointer"
                >
                    Bulk Import
                </button>

                <button
                    type="button"
                    wire:click="openCreateForm"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl bg-primary hover:bg-primary-hover text-sm font-medium text-white shadow-2xs transition cursor-pointer"
                >
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>New Template</span>
                </button>
            @else
                <span class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1 rounded-full bg-surface-container border border-outline-variant text-xs font-semibold text-on-surface-variant">
                    View only &bull; Admin required to edit
                </span>
            @endif
        </div>
    </div>

    <!-- Search & Status Filter Bar -->
    <div class="px-4 sm:px-6 py-3 bg-surface border-b border-outline-variant flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="relative flex items-center w-full lg:max-w-md min-h-[44px] bg-surface-card border border-outline-variant rounded-xl focus-within:border-primary focus-within:ring-1 focus-within:ring-primary transition">
            <svg aria-hidden="true" class="w-4 h-4 text-on-surface-variant ml-3 shrink-0 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
            </svg>
            <label for="template-search" class="visually-hidden">Search saved reply templates</label>
            <input
                id="template-search"
                type="search"
                x-model="query"
                placeholder="Search templates by title, trigger, or keyword..."
                class="w-full min-h-[44px] bg-transparent border-0 pl-2.5 pr-3 text-base sm:text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none"
            />
        </div>

        <div class="flex flex-wrap items-center justify-between lg:justify-end gap-3">
            <p class="text-xs text-on-surface-variant">
                Supports <code class="font-mono text-primary bg-amber-container/60 px-1.5 py-0.5 rounded">{name}</code>
            </p>
            <div role="group" aria-label="Filter templates by status" class="inline-flex items-center p-1 rounded-xl bg-surface-container border border-outline-variant gap-1">
                <button
                    type="button"
                    @click="statusFilter = 'all'"
                    :aria-pressed="(statusFilter === 'all').toString()"
                    :class="statusFilter === 'all' ? 'bg-surface-card text-on-surface shadow-2xs' : 'text-on-surface-variant hover:text-on-surface'"
                    class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer"
                >
                    All
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'active'"
                    :aria-pressed="(statusFilter === 'active').toString()"
                    :class="statusFilter === 'active' ? 'bg-surface-card text-on-live-container shadow-2xs' : 'text-on-surface-variant hover:text-on-surface'"
                    class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer"
                >
                    Active
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'muted'"
                    :aria-pressed="(statusFilter === 'muted').toString()"
                    :class="statusFilter === 'muted' ? 'bg-surface-card text-on-surface shadow-2xs' : 'text-on-surface-variant hover:text-on-surface'"
                    class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer"
                >
                    Muted
                </button>
            </div>
        </div>
    </div>

    <div class="p-4 sm:p-6 space-y-5 bg-surface">
        @if($flashMessage)
            <div role="status" aria-live="polite" class="rounded-xl bg-amber-container/70 border border-amber-accent/25 px-4 py-2.5 text-xs font-medium text-on-amber-container flex items-center justify-between gap-2">
                <span>{{ $flashMessage }}</span>
                <button type="button" wire:click="$set('flashMessage', null)" aria-label="Dismiss message" class="text-on-amber-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- Preview Compiled Section -->
        @if($showPreviewModal)
            <div id="compiled-templates-preview" class="rounded-2xl bg-espresso text-white p-5 space-y-3">
                <div class="flex items-center justify-between border-b border-stone-800 pb-2.5">
                    <span class="text-xs font-mono font-semibold text-on-espresso">
                        Appended to Gemini systemInstruction (Sample Customer: "Maria"):
                    </span>
                    <button type="button" wire:click="$set('showPreviewModal', false)" class="text-xs text-stone-300 hover:text-white cursor-pointer">
                        Close
                    </button>
                </div>
                <pre class="text-xs font-mono whitespace-pre-wrap text-stone-200 max-h-60 overflow-y-auto custom-scroller leading-relaxed">{{ $compiledSection ?: 'No active templates selected.' }}</pre>
            </div>
        @endif

        <!-- Native <dialog> Modal for Bulk Import / Paste -->
        <dialog
            wire:ignore.self
            id="bulk-import-dialog"
            aria-labelledby="bulk-import-title"
            closedby="any"
            x-data
            x-effect="$wire.showBulkImportModal ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
            @close="if ($wire.showBulkImportModal) $wire.closeBulkImportModal()"
            class="modern-dialog w-full max-w-2xl p-4"
        >
            <div class="bg-surface-card rounded-2xl border border-outline-variant shadow-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-outline-variant bg-espresso text-white flex items-center justify-between gap-3">
                    <div>
                        <h1 id="bulk-import-title" class="font-display text-base font-semibold text-on-espresso">
                            Bulk Import / Paste Saved Replies
                        </h1>
                        <p class="text-xs text-stone-300 mt-0.5">
                            Paste multiple Meta Business Suite saved replies using <code class="font-mono text-on-espresso">title | trigger_keyword | content</code>.
                        </p>
                    </div>
                    <button
                        type="button"
                        command="close"
                        commandfor="bulk-import-dialog"
                        wire:click="closeBulkImportModal"
                        aria-label="Close modal"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-stone-300 hover:text-white hover:bg-stone-800 text-lg leading-none cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <form wire:submit="processBulkImport" aria-label="Bulk import saved replies" class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <label for="bulk-import-text" class="text-on-surface-variant font-medium">
                            Format per entry: <code class="font-mono bg-surface-container px-1.5 py-0.5 rounded text-on-surface">Title | Trigger Topic | Reply Content</code>
                        </label>
                        <button
                            type="button"
                            wire:click="loadSampleBulkImport"
                            class="text-primary hover:text-primary-hover font-semibold underline underline-offset-4 cursor-pointer"
                        >
                            Load Sample Format
                        </button>
                    </div>

                    <div>
                        <textarea
                            id="bulk-import-text"
                            wire:model="bulkImportText"
                            rows="9"
                            autofocus
                            required
                            @error('bulkImportText') aria-invalid="true" aria-describedby="bulk-import-error" @enderror
                            placeholder="Out-of-Town Fee | When client asks for Tagaytay OOTF | Hello {name}! ✨ Our Tagaytay OOTF is ₱1,500..."
                            class="w-full rounded-xl border border-outline-variant bg-surface p-4 font-mono text-base sm:text-xs leading-relaxed text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        ></textarea>
                        @error('bulkImportText')
                            <p id="bulk-import-error" class="mt-1.5 text-xs text-rose-alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-outline-variant">
                        <button
                            type="button"
                            wire:click="seedStandardTemplates"
                            class="text-xs font-medium text-on-surface-variant hover:text-on-surface underline underline-offset-4 cursor-pointer"
                        >
                            Re-seed Default áscents Templates
                        </button>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                command="close"
                                commandfor="bulk-import-dialog"
                                wire:click="closeBulkImportModal"
                                class="min-h-[44px] rounded-xl border border-outline-variant bg-surface-card px-4 py-2 text-sm font-medium text-on-surface hover:bg-surface-container cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="min-h-[44px] rounded-xl bg-primary hover:bg-primary-hover px-5 py-2 text-sm font-medium text-white shadow-2xs transition cursor-pointer"
                            >
                                Import All Saved Replies
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </dialog>

        <!-- Create / Edit Single Template Form -->
        @if($showForm)
            <form wire:submit="saveTemplate" aria-label="Saved reply template editor" class="rounded-2xl border border-amber-accent/30 bg-surface-card p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-base font-semibold text-on-surface">
                        {{ $editingId ? 'Edit Saved Reply Template' : 'Add Saved Reply Template' }}
                    </h3>
                    <button type="button" wire:click="cancelEdit" class="text-xs font-medium text-on-surface-variant hover:text-on-surface cursor-pointer">
                        Cancel
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="template-title" class="block text-xs font-semibold text-on-surface mb-1.5">
                            Template Title <span aria-hidden="true" class="text-rose-alert">*</span>
                        </label>
                        <input
                            id="template-title"
                            type="text"
                            wire:model="title"
                            required
                            placeholder="e.g., Out-of-Town Fee (Tagaytay / Cavite)"
                            @error('title') aria-invalid="true" aria-describedby="template-title-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border border-outline-variant bg-surface px-3.5 py-2 text-base sm:text-sm text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                        @error('title') <p id="template-title-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="template-trigger-topic" class="block text-xs font-semibold text-on-surface mb-1.5">
                            Trigger Topic / Customer Question <span aria-hidden="true" class="text-rose-alert">*</span>
                        </label>
                        <input
                            id="template-trigger-topic"
                            type="text"
                            wire:model="triggerTopic"
                            required
                            placeholder="e.g., When a client asks about transport/OOTF charges"
                            @error('triggerTopic') aria-invalid="true" aria-describedby="template-trigger-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border border-outline-variant bg-surface px-3.5 py-2 text-base sm:text-sm text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                        @error('triggerTopic') <p id="template-trigger-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="template-body" class="block text-xs font-semibold text-on-surface mb-1.5">
                        Saved Reply Body (Use <code class="font-mono text-primary">{name}</code> for customer's first name) <span aria-hidden="true" class="text-rose-alert">*</span>
                    </label>
                    <textarea
                        id="template-body"
                        wire:model="templateBody"
                        rows="5"
                        required
                        placeholder="Hello {name}! ✨ Welcome to áscents FRAGRANCE..."
                        @error('templateBody') aria-invalid="true" aria-describedby="template-body-error" @enderror
                        class="w-full rounded-xl border border-outline-variant bg-surface p-3.5 text-base sm:text-sm leading-relaxed text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    ></textarea>
                    @error('templateBody') <p id="template-body-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-outline-variant">
                    <label for="template-is-active" class="inline-flex items-center gap-2 min-h-[44px] text-xs font-medium text-on-surface cursor-pointer">
                        <input id="template-is-active" type="checkbox" wire:model="isActive" class="w-4 h-4 rounded border-outline-variant accent-primary" />
                        <span>Active (Include in Gemini <code class="font-mono">systemInstruction</code>)</span>
                    </label>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="cancelEdit"
                            class="min-h-[44px] rounded-xl border border-outline-variant bg-surface-card px-4 py-2 text-sm font-medium text-on-surface hover:bg-surface-container cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="min-h-[44px] rounded-xl bg-primary hover:bg-primary-hover px-5 py-2 text-sm font-medium text-white shadow-2xs transition cursor-pointer"
                        >
                            {{ $editingId ? 'Update Template' : 'Save Template' }}
                        </button>
                    </div>
                </div>
            </form>
        @endif

        <!-- Stitch 2-Column Templates Card Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
            @forelse($templates as $template)
                <article
                    wire:key="tpl-{{ $template->id }}"
                    x-show="matches(@js($template->title), @js($template->trigger_topic), @js($template->template_body), @js((bool) $template->is_active))"
                    class="bg-surface-card border border-outline-variant rounded-2xl p-5 shadow-2xs flex flex-col justify-between gap-4 h-full transition {{ $template->is_active ? '' : 'opacity-75' }}"
                >
                    <div class="flex flex-col gap-2.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-surface-container border border-outline-variant text-primary max-w-full truncate" title="{{ $template->trigger_topic }}">
                                {{ Str::limit($template->trigger_topic, 42) }}
                            </span>
                            @if($template->is_active)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-live-container text-on-live-container text-[11px] font-semibold shrink-0">
                                    AI Reference On
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-container border border-outline-variant text-on-surface-variant text-[11px] font-semibold shrink-0">
                                    Muted
                                </span>
                            @endif
                        </div>

                        <h3 class="text-[15px] font-semibold text-on-surface">{{ $template->title }}</h3>
                        <p class="text-sm text-on-surface-variant whitespace-pre-line leading-relaxed line-clamp-5 text-pretty">{{ $template->template_body }}</p>
                    </div>

                    <div class="pt-3 border-t border-outline-variant flex flex-wrap items-center justify-between gap-2">
                        <button
                            type="button"
                            @click="copyReply({{ $template->id }}, @js($template->template_body))"
                            class="inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-xl bg-surface-card border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container transition cursor-pointer"
                        >
                            <svg aria-hidden="true" class="w-3.5 h-3.5 text-on-surface-variant" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75" />
                            </svg>
                            <span x-text="copiedId === {{ $template->id }} ? 'Copied' : 'Copy Reply'"></span>
                        </button>

                        @if($isAdmin)
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    wire:click="toggleActive({{ $template->id }})"
                                    aria-label="{{ $template->is_active ? 'Mute' : 'Activate' }} {{ $template->title }}"
                                    class="min-h-[40px] px-3 rounded-xl border text-xs font-semibold transition cursor-pointer {{ $template->is_active ? 'border-amber-accent/25 bg-amber-container text-on-amber-container hover:bg-amber-container/80' : 'border-emerald-live/25 bg-live-container text-on-live-container hover:bg-live-container/80' }}"
                                >
                                    {{ $template->is_active ? 'Mute' : 'Activate' }}
                                </button>
                                <button
                                    type="button"
                                    wire:click="editTemplate({{ $template->id }})"
                                    aria-label="Edit {{ $template->title }}"
                                    class="min-h-[40px] px-3 rounded-xl text-xs font-semibold text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition cursor-pointer"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    wire:click="deleteTemplate({{ $template->id }})"
                                    aria-label="Delete {{ $template->title }}"
                                    class="min-h-[40px] px-3 rounded-xl text-xs font-semibold text-rose-alert hover:bg-rose-container transition cursor-pointer"
                                >
                                    Delete
                                </button>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 text-center py-10 text-sm text-on-surface-variant">
                    No saved reply templates yet. Click <strong>New Template</strong> or <strong>Bulk Import</strong> to add your Meta Business Suite responses.
                </div>
            @endforelse
        </div>
    </div>
</section>
