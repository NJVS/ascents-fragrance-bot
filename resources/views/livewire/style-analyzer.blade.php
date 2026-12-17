<section aria-labelledby="style-analyzer-heading" class="bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex flex-col">
    <!-- Top Toolbar -->
    <div class="px-4 sm:px-6 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="style-analyzer-heading" class="font-display text-xl font-semibold text-on-surface tracking-tight">
                Past Conversation Style Extractor
            </h2>
            <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">
                Feed past Meta Business Suite chats via Graph API, JSON export, or raw paste so Gemini learns your greetings, Taglish/English phrasing, and FAQ style.
            </p>
        </div>

        <button
            type="button"
            wire:click="fetchFromMetaGraphApi"
            wire:loading.attr="disabled"
            wire:target="fetchFromMetaGraphApi"
            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-xl bg-primary hover:bg-primary-hover text-sm font-medium text-white shadow-2xs disabled:opacity-60 transition cursor-pointer shrink-0"
        >
            <svg aria-hidden="true" wire:loading.remove wire:target="fetchFromMetaGraphApi" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <progress wire:loading wire:target="fetchFromMetaGraphApi" aria-label="Fetching recent Meta threads" class="loading-spinner text-white"></progress>
            <span wire:loading.remove wire:target="fetchFromMetaGraphApi">Fetch Recent Threads</span>
            <span wire:loading wire:target="fetchFromMetaGraphApi">Fetching Meta Threads...</span>
        </button>
    </div>

    <div class="p-4 sm:p-6 space-y-5 bg-surface">
        @if($errorMessage)
            <div role="alert" class="rounded-xl bg-rose-container border border-rose-alert/25 p-4 text-xs text-on-rose-container flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">Style Extractor Notice</p>
                    <p class="mt-0.5">{{ $errorMessage }}</p>
                </div>
                <button type="button" wire:click="$set('errorMessage', null)" aria-label="Dismiss error" class="text-on-rose-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer">&times;</button>
            </div>
        @endif

        @if($successMessage)
            <div role="status" aria-live="polite" class="rounded-xl bg-live-container border border-emerald-live/25 p-4 text-xs text-on-live-container flex items-start justify-between gap-3">
                <p class="font-semibold">{{ $successMessage }}</p>
                <button type="button" wire:click="$set('successMessage', null)" aria-label="Dismiss status message" class="text-on-live-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- Input Controls -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <label for="json-export-file" class="inline-flex items-center gap-2 min-h-[44px] rounded-xl border border-outline-variant bg-surface-card hover:bg-surface-container px-4 py-2 text-xs font-semibold text-on-surface cursor-pointer transition">
                    <svg aria-hidden="true" class="w-4 h-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span>Upload Meta JSON Export</span>
                    <input id="json-export-file" type="file" wire:model="jsonExportFile" accept=".json,.txt" class="visually-hidden" />
                </label>

                <button
                    type="button"
                    wire:click="loadSamplePastChats"
                    class="inline-flex items-center min-h-[44px] rounded-xl border border-outline-variant bg-surface-card hover:bg-surface-container px-4 py-2 text-xs font-semibold text-on-surface-variant hover:text-on-surface transition cursor-pointer"
                >
                    Load Sample Taglish/English Chats
                </button>
            </div>

            <span class="font-mono text-xs text-on-surface-variant">
                GET /v21.0/me/conversations
            </span>
        </div>

        <!-- Raw Past Conversation Logs Card -->
        <div class="bg-surface-card border border-outline-variant rounded-2xl p-4 sm:p-5 space-y-3">
            <label for="raw-conversation-logs" class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                Raw Past Conversation Logs / Parsed Meta JSON
            </label>
            <textarea
                id="raw-conversation-logs"
                wire:model="rawConversationLogs"
                rows="8"
                required
                @error('rawConversationLogs') aria-invalid="true" aria-describedby="raw-logs-error" @enderror
                placeholder="Paste raw customer conversations from Meta Business Suite here, upload a Meta JSON export file above, or click 'Fetch Recent Threads'..."
                class="w-full rounded-xl border border-outline-variant bg-surface p-4 font-mono text-base sm:text-xs leading-relaxed text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary custom-scroller"
            ></textarea>
            @error('rawConversationLogs')
                <p id="raw-logs-error" class="text-xs text-rose-alert font-medium">{{ $message }}</p>
            @enderror

            <div class="flex justify-end pt-1">
                <button
                    type="button"
                    wire:click="analyzeStyle"
                    wire:loading.attr="disabled"
                    wire:target="analyzeStyle"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-espresso hover:bg-stone-800 px-5 py-2.5 text-sm font-medium text-white shadow-2xs disabled:opacity-60 transition cursor-pointer"
                >
                    <svg aria-hidden="true" wire:loading.remove wire:target="analyzeStyle" class="w-4 h-4 text-on-espresso" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                    </svg>
                    <progress wire:loading wire:target="analyzeStyle" aria-label="Analyzing writing style" class="loading-spinner text-on-espresso"></progress>
                    <span wire:loading.remove wire:target="analyzeStyle">Analyze Writing Style &amp; Extract Ruleset</span>
                    <span wire:loading wire:target="analyzeStyle">Analyzing with Gemini...</span>
                </button>
            </div>
        </div>

        <!-- Extracted Tone & FAQ Ruleset Output + One-Click Save -->
        @if($extractedRuleset !== null)
            <div class="rounded-2xl border border-amber-accent/30 bg-surface-card p-5 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-outline-variant pb-3">
                    <div>
                        <h3 class="font-display text-base font-semibold text-on-surface">
                            Extracted Tone &amp; FAQ Ruleset
                        </h3>
                        <p class="text-xs text-on-surface-variant mt-0.5">
                            Fine-tune the extracted ruleset below before saving it into <code class="font-mono">bot_settings.system_prompt</code>.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($isAdmin)
                            <button
                                type="button"
                                wire:click="saveRulesetToSystemPrompt('append')"
                                class="inline-flex items-center justify-center min-h-[44px] rounded-xl bg-emerald-live hover:bg-on-live-container px-4 py-2 text-xs font-semibold text-white shadow-2xs transition cursor-pointer"
                            >
                                One-Click Append to Prompt
                            </button>

                            <button
                                type="button"
                                wire:click="saveRulesetToSystemPrompt('replace')"
                                class="inline-flex items-center justify-center min-h-[44px] rounded-xl border border-outline-variant bg-surface-card hover:bg-surface-container px-4 py-2 text-xs font-semibold text-on-surface transition cursor-pointer"
                            >
                                Replace System Prompt
                            </button>
                        @else
                            <span class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1 rounded-full bg-surface-container border border-outline-variant text-xs font-semibold text-on-surface-variant">
                                View only &bull; Admin required to save to prompt
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="extracted-ruleset" class="visually-hidden">Extracted Tone &amp; FAQ Ruleset</label>
                    <textarea
                        id="extracted-ruleset"
                        wire:model="extractedRuleset"
                        rows="10"
                        @readonly(! $isAdmin)
                        class="w-full rounded-xl border border-outline-variant p-4 font-mono text-base sm:text-xs leading-relaxed text-on-surface focus:outline-none custom-scroller {{ $isAdmin ? 'bg-surface focus:bg-surface-card focus:border-primary focus:ring-1 focus:ring-primary' : 'bg-surface-container/60 cursor-default' }}"
                    ></textarea>
                </div>
            </div>
        @endif
    </div>
</section>
