<section aria-labelledby="templates-heading" class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-stone-100 bg-stone-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 id="templates-heading" class="text-sm font-semibold text-stone-900 uppercase tracking-wider">
                    Meta Saved Replies &amp; FAQ Templates
                </h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">
                    {{ $activeCount }} Active in Prompt
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">
                Supports <code class="font-mono text-amber-800 bg-amber-50 px-1 rounded">{name}</code> placeholders (auto-filled from Meta Graph API <code class="font-mono text-stone-700">first_name</code>).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="$toggle('showPreviewModal')"
                aria-expanded="{{ $showPreviewModal ? 'true' : 'false' }}"
                aria-controls="compiled-templates-preview"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50 transition cursor-pointer"
            >
                {{ $showPreviewModal ? 'Hide Preview' : 'Preview Injected' }}
            </button>

            <button
                type="button"
                wire:click="openBulkImportModal"
                class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100 transition cursor-pointer"
            >
                <span>Bulk Import / Paste</span>
            </button>

            <button
                type="button"
                wire:click="openCreateForm"
                class="inline-flex items-center gap-1.5 rounded-xl bg-stone-900 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-stone-800 transition cursor-pointer"
            >
                <span>+ New Reply</span>
            </button>
        </div>
    </div>

    <div class="p-6 space-y-5">
        @if($flashMessage)
            <div role="status" aria-live="polite" class="rounded-xl bg-amber-50/90 border border-amber-200 px-4 py-2.5 text-xs font-medium text-amber-900 flex items-center justify-between">
                <span>{{ $flashMessage }}</span>
                <button type="button" wire:click="$set('flashMessage', null)" aria-label="Dismiss message" class="text-amber-700 hover:text-amber-900 px-1 cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- Preview Compiled Section -->
        @if($showPreviewModal)
            <div id="compiled-templates-preview" class="rounded-xl bg-stone-900 text-stone-100 p-4 space-y-2">
                <div class="flex items-center justify-between border-b border-stone-800 pb-2">
                    <span class="text-xs font-mono font-semibold text-amber-400">
                        Appended to Gemini systemInstruction (Sample Customer: "Maria"):
                    </span>
                    <button type="button" wire:click="$set('showPreviewModal', false)" class="text-xs text-stone-400 hover:text-white cursor-pointer">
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
            <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100 bg-stone-900 text-white flex items-center justify-between">
                    <div>
                        <h1 id="bulk-import-title" class="text-sm font-semibold uppercase tracking-wider text-amber-400">
                            Bulk Import / Paste Saved Replies
                        </h1>
                        <p class="text-xs text-stone-300 mt-0.5">
                            Paste multiple Meta Business Suite saved replies at once using <code class="font-mono text-amber-300">title | trigger_keyword | content</code>.
                        </p>
                    </div>
                    <button
                        type="button"
                        command="close"
                        commandfor="bulk-import-dialog"
                        wire:click="closeBulkImportModal"
                        aria-label="Close modal"
                        class="text-stone-400 hover:text-white text-lg leading-none px-1.5 py-1 cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <form wire:submit="processBulkImport" aria-label="Bulk import saved replies" class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <label for="bulk-import-text" class="text-stone-600 font-medium">
                            Format per entry: <code class="font-mono bg-stone-100 px-1.5 py-0.5 rounded text-stone-800">Title | Trigger Keyword / Topic | Reply Content</code>
                        </label>
                        <button
                            type="button"
                            wire:click="loadSampleBulkImport"
                            class="text-amber-700 hover:text-amber-900 font-semibold underline cursor-pointer"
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
                            placeholder="Out-of-Town Fee | When client asks for Tagaytay OOTF | Hello {name}! ✨ Our Tagaytay OOTF is ₱1,500...&#10;Lead Time FAQ | When client asks how early to book | Hello {name}! ✨ We recommend booking 3-4 weeks ahead..."
                            class="w-full rounded-xl border border-stone-300 bg-stone-50/50 p-4 font-mono text-base sm:text-xs leading-relaxed text-stone-800 focus:bg-white focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                        ></textarea>
                        @error('bulkImportText')
                            <p id="bulk-import-error" class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                        <button
                            type="button"
                            wire:click="seedStandardTemplates"
                            class="text-xs font-medium text-stone-600 hover:text-stone-900 underline cursor-pointer"
                        >
                            Re-seed Default áscents Templates
                        </button>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                command="close"
                                commandfor="bulk-import-dialog"
                                wire:click="closeBulkImportModal"
                                class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50 cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="rounded-xl bg-amber-600 hover:bg-amber-700 px-5 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer"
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
            <form wire:submit="saveTemplate" aria-label="Saved reply template editor" class="rounded-xl border border-amber-200 bg-amber-50/30 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-900">
                        {{ $editingId ? 'Edit Saved Reply Template' : 'Add Meta Business Suite Saved Reply' }}
                    </h3>
                    <button type="button" wire:click="cancelEdit" class="text-xs text-stone-500 hover:text-stone-800 cursor-pointer">
                        Cancel
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="template-title" class="block text-xs font-medium text-stone-700 mb-1">
                            Template Title <span aria-hidden="true" class="text-rose-600">*</span>
                        </label>
                        <input
                            id="template-title"
                            type="text"
                            wire:model="title"
                            required
                            placeholder="e.g., Out-of-Town Fee (Tagaytay / Cavite)"
                            @error('title') aria-invalid="true" aria-describedby="template-title-error" @enderror
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-base sm:text-xs text-stone-800 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                        />
                        @error('title') <p id="template-title-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="template-trigger-topic" class="block text-xs font-medium text-stone-700 mb-1">
                            Trigger Topic / Customer Question <span aria-hidden="true" class="text-rose-600">*</span>
                        </label>
                        <input
                            id="template-trigger-topic"
                            type="text"
                            wire:model="triggerTopic"
                            required
                            placeholder="e.g., When a client asks about transport/OOTF charges outside Metro Manila"
                            @error('triggerTopic') aria-invalid="true" aria-describedby="template-trigger-error" @enderror
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-base sm:text-xs text-stone-800 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                        />
                        @error('triggerTopic') <p id="template-trigger-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="template-body" class="block text-xs font-medium text-stone-700 mb-1">
                        Saved Reply Body (Use <code class="font-mono text-amber-800">{name}</code> for customer's first name) <span aria-hidden="true" class="text-rose-600">*</span>
                    </label>
                    <textarea
                        id="template-body"
                        wire:model="templateBody"
                        rows="5"
                        required
                        placeholder="Hello {name}! ✨ Welcome to áscents FRAGRANCE..."
                        @error('templateBody') aria-invalid="true" aria-describedby="template-body-error" @enderror
                        class="w-full rounded-xl border border-stone-300 bg-white p-3.5 text-base sm:text-xs leading-relaxed text-stone-800 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                    ></textarea>
                    @error('templateBody') <p id="template-body-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label for="template-is-active" class="inline-flex items-center gap-2 text-xs font-medium text-stone-700 cursor-pointer py-1">
                        <input id="template-is-active" type="checkbox" wire:model="isActive" class="rounded border-stone-300 text-amber-600 focus:ring-amber-600" />
                        <span>Active (Include in Gemini <code class="font-mono">systemInstruction</code>)</span>
                    </label>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="cancelEdit"
                            class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-xl bg-amber-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-amber-700 cursor-pointer"
                        >
                            {{ $editingId ? 'Update Template' : 'Save Template' }}
                        </button>
                    </div>
                </div>
            </form>
        @endif

        <!-- Templates List -->
        <div class="space-y-3">
            @forelse($templates as $template)
                <article
                    wire:key="tpl-{{ $template->id }}"
                    class="rounded-xl border {{ $template->is_active ? 'border-stone-200 bg-white' : 'border-stone-200/60 bg-stone-50/60 opacity-75' }} p-4 transition"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-1 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-xs font-semibold text-stone-900">{{ $template->title }}</h3>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-stone-100 text-stone-700">
                                    Trigger: {{ $template->trigger_topic }}
                                </span>
                                @if($template->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-stone-200 text-stone-600">
                                        Muted
                                    </span>
                                @endif
                            </div>

                            <div class="mt-2 rounded-lg bg-stone-50 border border-stone-100 p-3 text-xs text-stone-700 whitespace-pre-line leading-relaxed">{{ $template->template_body }}</div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end justify-end gap-2 shrink-0">
                            <button
                                type="button"
                                wire:click="toggleActive({{ $template->id }})"
                                aria-label="{{ $template->is_active ? 'Mute' : 'Activate' }} {{ $template->title }}"
                                class="text-[11px] font-medium px-2.5 py-1 min-h-7 rounded-lg border transition cursor-pointer {{ $template->is_active ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                            >
                                {{ $template->is_active ? 'Mute' : 'Activate' }}
                            </button>

                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="editTemplate({{ $template->id }})"
                                    aria-label="Edit {{ $template->title }}"
                                    class="text-[11px] font-medium text-stone-600 hover:text-stone-900 px-2 py-1 rounded hover:bg-stone-100 cursor-pointer"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    wire:click="deleteTemplate({{ $template->id }})"
                                    aria-label="Delete {{ $template->title }}"
                                    class="text-[11px] font-medium text-rose-600 hover:text-rose-800 px-2 py-1 rounded hover:bg-rose-50 cursor-pointer"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="text-center py-6 text-xs text-stone-500">
                    No saved reply templates yet. Click <strong>+ New Reply</strong> or <strong>Bulk Import / Paste</strong> to add your Meta Business Suite responses.
                </div>
            @endforelse
        </div>
    </div>
</section>
