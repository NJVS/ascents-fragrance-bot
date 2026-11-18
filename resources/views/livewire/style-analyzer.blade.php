<div class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-stone-100 bg-gradient-to-r from-stone-900 via-stone-800 to-stone-900 text-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-amber-500 text-stone-950 text-xs font-bold">
                    ✨
                </span>
                <h3 class="text-sm font-semibold text-white uppercase tracking-wider">
                    Past Conversation Style Extractor
                </h3>
            </div>
            <p class="text-xs text-stone-300 mt-0.5">
                Feed past Meta Business Suite chats via Graph API, JSON export, or raw paste so Gemini learns your greetings, Taglish/English phrasing, and FAQ responses.
            </p>
        </div>

        <button
            type="button"
            wire:click="fetchFromMetaGraphApi"
            wire:loading.attr="disabled"
            wire:target="fetchFromMetaGraphApi"
            class="inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 px-4 py-2 text-xs font-semibold shadow-xs transition cursor-pointer shrink-0 disabled:opacity-60"
        >
            <svg wire:loading.remove wire:target="fetchFromMetaGraphApi" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <svg wire:loading wire:target="fetchFromMetaGraphApi" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span wire:loading.remove wire:target="fetchFromMetaGraphApi">Fetch Recent Threads (Graph API v21.0)</span>
            <span wire:loading wire:target="fetchFromMetaGraphApi">Fetching Meta Threads...</span>
        </button>
    </div>

    <div class="p-6 space-y-5">
        @if($errorMessage)
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">Style Extractor Notice</p>
                    <p class="mt-0.5">{{ $errorMessage }}</p>
                </div>
                <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-700 hover:text-rose-950">&times;</button>
            </div>
        @endif

        @if($successMessage)
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs text-emerald-900 flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">{{ $successMessage }}</p>
                </div>
                <button type="button" wire:click="$set('successMessage', null)" class="text-emerald-700 hover:text-emerald-950">&times;</button>
            </div>
        @endif

        <!-- Input Controls: Upload JSON or Load Sample -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex items-center gap-2 rounded-xl border border-stone-300 bg-stone-50 hover:bg-stone-100 px-3.5 py-2 text-xs font-medium text-stone-700 cursor-pointer transition">
                    <svg class="w-4 h-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span>Upload Meta JSON Export</span>
                    <input type="file" wire:model="jsonExportFile" accept=".json,.txt" class="hidden" />
                </label>

                <button
                    type="button"
                    wire:click="loadSamplePastChats"
                    class="rounded-xl border border-stone-200 bg-stone-100 hover:bg-amber-50 hover:text-amber-900 px-3.5 py-2 text-xs font-medium text-stone-700 transition cursor-pointer"
                >
                    Load Sample Taglish/English Chats
                </button>
            </div>

            <span class="text-[11px] font-mono text-stone-400">
                GET /v21.0/me/conversations?fields=messages{message,from,created_time}
            </span>
        </div>

        <!-- Raw Past Conversation Logs Textarea -->
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1.5">
                Raw Past Conversation Logs / Parsed Meta JSON
            </label>
            <textarea
                wire:model="rawConversationLogs"
                rows="8"
                placeholder="Paste raw customer conversations from Meta Business Suite here, upload a Meta JSON export file above, or click 'Fetch Recent Threads'..."
                class="w-full rounded-xl border border-stone-300 bg-stone-50/40 p-3.5 font-mono text-xs leading-relaxed text-stone-800 focus:bg-white focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
            ></textarea>
            @error('rawConversationLogs')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button
                type="button"
                wire:click="analyzeStyle"
                wire:loading.attr="disabled"
                wire:target="analyzeStyle"
                class="inline-flex items-center gap-2 rounded-xl bg-stone-900 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-stone-800 focus:outline-none focus:ring-2 focus:ring-stone-900 focus:ring-offset-2 disabled:opacity-60 transition cursor-pointer"
            >
                <svg wire:loading.remove wire:target="analyzeStyle" class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
                <svg wire:loading wire:target="analyzeStyle" class="w-4 h-4 animate-spin text-amber-400" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span wire:loading.remove wire:target="analyzeStyle">Analyze Writing Style &amp; Extract Tone Ruleset</span>
                <span wire:loading wire:target="analyzeStyle">Analyzing with Gemini...</span>
            </button>
        </div>

        <!-- Extracted Tone & FAQ Ruleset Output + One-Click Save -->
        @if($extractedRuleset !== null)
            <div class="rounded-xl border border-amber-300 bg-amber-50/40 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200/80 pb-3">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-amber-950">
                            Extracted Tone &amp; FAQ Ruleset
                        </h4>
                        <p class="text-[11px] text-amber-800">
                            You can fine-tune the extracted ruleset below before saving it into <code class="font-mono">bot_settings.system_prompt</code>.
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            wire:click="saveRulesetToSystemPrompt('append')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer"
                        >
                            <span>One-Click Append to System Prompt</span>
                        </button>

                        <button
                            type="button"
                            wire:click="saveRulesetToSystemPrompt('replace')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-100 px-3.5 py-2 text-xs font-medium text-stone-700 transition cursor-pointer"
                        >
                            <span>Replace System Prompt</span>
                        </button>
                    </div>
                </div>

                <textarea
                    wire:model="extractedRuleset"
                    rows="10"
                    class="w-full rounded-xl border border-amber-300 bg-white p-4 font-mono text-xs leading-relaxed text-stone-800 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                ></textarea>
            </div>
        @endif
    </div>
</div>

