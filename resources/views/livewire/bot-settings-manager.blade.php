<div class="space-y-6">
    @if(in_array($mode, ['full', 'kill-switch'], true))
    <!-- Persistent Global AI Auto-Responder Kill-Switch Bar -->
    <section
        aria-labelledby="global-bot-heading"
        class="bg-surface-card rounded-2xl border border-outline-variant shadow-xs px-4 sm:px-6 py-3.5"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <span
                    role="status"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $isEnabled ? 'bg-live-container text-on-live-container' : 'bg-rose-container text-on-rose-container' }}"
                >
                    <span
                        aria-hidden="true"
                        class="w-2 h-2 rounded-full {{ $isEnabled ? 'bg-emerald-live animate-pulse motion-reduce:animate-none' : 'bg-rose-alert' }}"
                    ></span>
                    <span>{{ $isEnabled ? 'LIVE' : 'KILL-SWITCH ON' }}</span>
                </span>

                <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                    <h2 id="global-bot-heading" class="text-[15px] font-semibold text-on-surface">
                        Global AI Auto-Responder
                    </h2>
                    <p id="global-switch-desc" class="text-xs sm:text-sm text-on-surface-variant">
                        Facebook Messenger &amp; Instagram DM webhooks
                    </p>
                </div>
            </div>

            <!-- Native Accessible Switch Control (44px touch area, opens confirmation dialog) -->
            <label for="global-bot-switch" class="inline-flex items-center gap-3 min-h-[44px] cursor-pointer">
                <span class="text-[11px] font-semibold uppercase tracking-wider {{ $isEnabled ? 'text-on-live-container' : 'text-on-rose-container' }}">
                    {{ $isEnabled ? 'Auto-Reply Active' : 'Bot Disabled' }}
                </span>
                <input
                    id="global-bot-switch"
                    type="checkbox"
                    switch
                    aria-describedby="global-switch-desc"
                    @checked($isEnabled)
                    x-bind:checked="$wire.isEnabled"
                    @click.prevent="$wire.requestToggleConfirmation()"
                    class="switch-emerald w-11 h-6"
                />
            </label>
        </div>

        <!-- Native <dialog> Confirmation Modal for Global Kill-Switch -->
        <dialog
            wire:ignore.self
            id="kill-switch-confirm-dialog"
            aria-labelledby="kill-switch-dialog-title"
            closedby="any"
            x-data
            x-effect="$wire.showToggleConfirmModal ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
            @close="if ($wire.showToggleConfirmModal) $wire.cancelToggleConfirmation()"
            class="modern-dialog w-full max-w-md p-4"
        >
            <div class="bg-surface-card rounded-2xl border border-outline-variant shadow-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-outline-variant flex items-center justify-between {{ $isEnabled ? 'bg-rose-container/80' : 'bg-live-container/80' }}">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="inline-flex items-center justify-center w-9 h-9 rounded-xl {{ $isEnabled ? 'bg-rose-container text-on-rose-container' : 'bg-live-container text-on-live-container' }}">
                            @if($isEnabled)
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                            @else
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9" />
                                </svg>
                            @endif
                        </span>
                        <h1 id="kill-switch-dialog-title" class="font-display text-base font-semibold text-on-surface">
                            {{ $isEnabled ? 'Pause Global AI Auto-Responder?' : 'Re-enable Global AI Auto-Responder?' }}
                        </h1>
                    </div>
                    <button
                        type="button"
                        command="close"
                        commandfor="kill-switch-confirm-dialog"
                        wire:click="cancelToggleConfirmation"
                        aria-label="Close confirmation dialog"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container text-lg leading-none cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-sm leading-relaxed text-on-surface-variant">
                        @if($isEnabled)
                            Engaging the kill-switch will immediately <strong class="text-on-surface">stop all automated Gemini AI replies</strong> for incoming Facebook Messenger and Instagram DM messages until you turn the bot back on.
                        @else
                            Enabling the bot will immediately <strong class="text-on-surface">resume automated Gemini AI replies</strong> for incoming Facebook Messenger and Instagram DM messages (threads marked for Human Takeover will remain paused).
                        @endif
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-outline-variant">
                        <button
                            type="button"
                            autofocus
                            command="close"
                            commandfor="kill-switch-confirm-dialog"
                            wire:click="cancelToggleConfirmation"
                            class="min-h-[44px] rounded-xl border border-outline-variant bg-surface-card px-4 py-2 text-sm font-medium text-on-surface hover:bg-surface-container cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="confirmToggleBotStatus"
                            class="min-h-[44px] rounded-xl px-4 py-2 text-sm font-medium text-white shadow-2xs transition cursor-pointer {{ $isEnabled ? 'bg-rose-alert hover:bg-on-rose-container' : 'bg-emerald-live hover:bg-on-live-container' }}"
                        >
                            {{ $isEnabled ? 'Yes, Pause Bot' : 'Yes, Enable Bot' }}
                        </button>
                    </div>
                </div>
            </div>
        </dialog>

        @if($statusMessage)
            <div
                role="status"
                aria-live="polite"
                x-data
                x-init="window.announceStatusMessage?.(@js($statusMessage))"
                class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-amber-container/70 border border-amber-accent/25 px-4 py-2.5 text-xs font-medium text-on-amber-container"
            >
                <div class="flex items-center gap-2">
                    <svg aria-hidden="true" class="w-4 h-4 text-primary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ $statusMessage }}</span>
                </div>
                <button
                    type="button"
                    wire:click="$set('statusMessage', null)"
                    aria-label="Dismiss status message"
                    class="text-on-amber-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer"
                >
                    &times;
                </button>
            </div>
        @endif
    </section>
    @endif

    @if(in_array($mode, ['full', 'prompt'], true))
    <!-- System Prompt & Model (Stitch 2-Column Layout) -->
    <form
        wire:submit="saveSettings"
        aria-labelledby="system-prompt-heading"
        class="flex flex-col gap-6"
    >
        <!-- Top Action Bar -->
        <div class="bg-surface-card border border-outline-variant rounded-2xl shadow-xs px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="system-prompt-heading" class="font-display text-xl font-semibold text-on-surface tracking-tight">
                    System Prompt &amp; Model
                </h2>
                <span role="status" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-live-container text-on-live-container font-mono text-xs font-medium tabular-nums">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-live" aria-hidden="true"></span>
                    <span>{{ $modelName ?: 'gemini-3.5-flash-lite' }} &bull; Active</span>
                </span>
            </div>

            @if($this->isAdmin)
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="saveSettings"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-xl bg-primary hover:bg-primary-hover text-sm font-medium text-white shadow-2xs disabled:opacity-60 transition cursor-pointer"
                >
                    <svg aria-hidden="true" wire:loading.remove wire:target="saveSettings" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <progress wire:loading wire:target="saveSettings" aria-label="Saving system prompt" class="loading-spinner text-white"></progress>
                    <span wire:loading.remove wire:target="saveSettings">Save Configuration</span>
                    <span wire:loading wire:target="saveSettings">Saving...</span>
                </button>
            @else
                <span class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full bg-surface-container border border-outline-variant text-xs font-semibold text-on-surface-variant">
                    <svg aria-hidden="true" class="w-3.5 h-3.5 text-on-surface-variant shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    <span>View only &bull; Admin required to edit</span>
                </span>
            @endif
        </div>

        @if($statusMessage)
            <div role="status" aria-live="polite" class="flex items-center justify-between gap-3 rounded-xl bg-amber-container/70 border border-amber-accent/25 px-4 py-2.5 text-xs font-medium text-on-amber-container">
                <span>{{ $statusMessage }}</span>
                <button type="button" wire:click="$set('statusMessage', null)" aria-label="Dismiss status message" class="text-on-amber-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- 2-Column Configuration Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left 8 Columns: System Prompt Editor (Read-only review for non-admins) -->
            <div
                x-data="{ charCount: ($wire.systemPrompt || '').length }"
                x-effect="charCount = ($wire.systemPrompt || '').length"
                class="lg:col-span-8 bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex flex-col"
            >
                <div class="px-4 sm:px-6 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-display text-lg font-semibold text-on-surface">
                                Brand Persona &amp; Concierge Rules
                            </h3>
                            @if(! $this->isAdmin)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-container border border-outline-variant text-[11px] font-semibold text-on-surface-variant">
                                    Read-only
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-on-surface-variant mt-0.5">
                            Defines booth packages, scent accords, pricing tiers, and handover instructions sent via <code class="font-mono">systemInstruction</code>.
                        </p>
                    </div>
                    <span class="font-mono text-xs text-on-surface-variant tabular-nums" x-text="charCount.toLocaleString() + ' chars'"></span>
                </div>

                <div class="p-4 sm:p-6 bg-surface space-y-3">
                    <label for="systemPrompt" class="visually-hidden">System Prompt &amp; Knowledge Base</label>
                    <textarea
                        id="systemPrompt"
                        wire:model="systemPrompt"
                        @if($this->isAdmin) @input="charCount = $el.value.length" @endif
                        rows="16"
                        required
                        @readonly(! $this->isAdmin)
                        @error('systemPrompt') aria-invalid="true" aria-describedby="system-prompt-error" @enderror
                        class="w-full rounded-xl border border-outline-variant p-4 font-mono text-base sm:text-xs leading-relaxed text-on-surface resize-y focus:outline-none custom-scroller {{ $this->isAdmin ? 'bg-surface-card focus:border-primary focus:ring-1 focus:ring-primary' : 'bg-surface-container/60 cursor-default' }}"
                        placeholder="Enter the system prompt for áscents FRAGRANCE..."
                    ></textarea>
                    @error('systemPrompt')
                        <p id="system-prompt-error" class="text-xs text-rose-alert font-medium">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-surface-container border border-outline-variant text-xs font-medium text-on-surface-variant">
                            Perfume &amp; Homespray Booths
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-surface-container border border-outline-variant text-xs font-medium text-on-surface-variant">
                            Tiered Guest Packages (50–200+ Pax)
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-surface-container border border-outline-variant text-xs font-medium text-on-surface-variant">
                            5 Scent Accords
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-container text-on-amber-container text-xs font-semibold">
                            Auto Handover Flag
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right 4 Columns: Model & Runtime Safeguards -->
            <aside class="lg:col-span-4 bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex flex-col">
                <div class="px-4 sm:px-6 py-4 border-b border-outline-variant">
                    <h3 class="font-display text-lg font-semibold text-on-surface">Model &amp; Safeguards</h3>
                </div>

                <div class="p-4 sm:p-6 flex flex-col gap-5">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="modelName" class="text-xs font-semibold text-on-surface">Gemini Model</label>
                            @if($this->isAdmin)
                                <button
                                    type="button"
                                    wire:click="refreshAvailableModels"
                                    wire:loading.attr="disabled"
                                    wire:target="refreshAvailableModels"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:text-primary-hover disabled:opacity-60 transition cursor-pointer"
                                >
                                    <progress wire:loading wire:target="refreshAvailableModels" aria-label="Refreshing Gemini models" class="loading-spinner text-primary"></progress>
                                    <span wire:loading.remove wire:target="refreshAvailableModels">Refresh list</span>
                                    <span wire:loading wire:target="refreshAvailableModels">Refreshing...</span>
                                </button>
                            @endif
                        </div>

                        <select
                            id="modelName"
                            wire:model="modelName"
                            required
                            @disabled(! $this->isAdmin)
                            @error('modelName') aria-invalid="true" aria-describedby="model-name-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border border-outline-variant px-3.5 font-mono text-base sm:text-xs text-on-surface focus:outline-none {{ $this->isAdmin ? 'bg-surface focus:bg-surface-card focus:border-primary focus:ring-1 focus:ring-primary cursor-pointer' : 'bg-surface-container/60 text-on-surface-variant cursor-not-allowed' }}"
                        >
                            @foreach($this->availableModels as $modelId => $modelLabel)
                                <option value="{{ $modelId }}">{{ $modelLabel }}</option>
                            @endforeach
                        </select>

                        @error('modelName')
                            <p id="model-name-error" class="text-xs text-rose-alert font-medium">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-on-surface-variant">
                            @if($this->isAdmin)
                                Used for live Meta webhooks, Test Prompt Sandbox, and Style Extractor.
                            @else
                                Only administrators can change the active Gemini model.
                            @endif
                        </p>
                    </div>

                    <div class="pt-4 border-t border-outline-variant space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-on-surface">Auto-Attach Package Flyers</p>
                                <p class="text-xs text-on-surface-variant mt-0.5">Sends catalog photos when reply tokens match.</p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-live-container text-on-live-container text-[11px] font-semibold shrink-0">Active</span>
                        </div>

                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-on-surface">Human Takeover Tagging</p>
                                <p class="text-xs text-on-surface-variant mt-0.5">Pauses AI &amp; applies Meta label on handover triggers.</p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-live-container text-on-live-container text-[11px] font-semibold shrink-0">Active</span>
                        </div>

                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-on-surface">Philippine Timezone (PHT)</p>
                                <p class="text-xs text-on-surface-variant mt-0.5">Injects current Asia/Manila date into Gemini context.</p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-container border border-outline-variant font-mono text-[11px] font-medium text-on-surface-variant shrink-0">UTC+8</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </form>
    @endif

    @if(in_array($mode, ['full', 'sandbox'], true))
    <!-- Test Prompt Sandbox (Stitch Luxury Espresso & Alabaster Design) -->
    <section
        aria-labelledby="sandbox-heading"
        x-data="{
            pendingMessage: '',
            isSending: false,
            scrollToBottom() {
                this.$nextTick(() => {
                    if (this.$refs.chatViewport) {
                        this.$refs.chatViewport.scrollTop = this.$refs.chatViewport.scrollHeight;
                    }
                });
            },
            submitSandbox() {
                const inputEl = this.$refs.sandboxInput;
                const text = (inputEl ? inputEl.value : (this.$wire.sandboxPrompt || '')).trim();
                if (!text || this.isSending) return;

                this.$wire.sandboxPrompt = text;
                this.pendingMessage = text;
                this.isSending = true;

                if (inputEl) {
                    inputEl.value = '';
                    inputEl.style.height = 'auto';
                }

                this.scrollToBottom();

                this.$wire.testPrompt().finally(() => {
                    this.pendingMessage = '';
                    this.isSending = false;
                    this.scrollToBottom();
                    if (this.$refs.sandboxInput) {
                        this.$refs.sandboxInput.focus();
                    }
                });
            }
        }"
        class="bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex flex-col"
    >
        <!-- Sandbox Header -->
        <div class="px-4 sm:px-6 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
            @php
                $simName = trim($sandboxCustomerName) !== '' ? trim($sandboxCustomerName) : 'Customer';
                $simInitials = collect(explode(' ', $simName))
                    ->filter()
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->take(2)
                    ->implode('');
            @endphp
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="sandbox-heading" class="font-display text-xl font-semibold text-on-surface tracking-tight">
                    Test Prompt Sandbox
                </h2>

                <!-- Simulated Customer Pill Input -->
                <div class="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-full bg-surface-container border border-outline-variant focus-within:border-primary focus-within:ring-1 focus-within:ring-primary transition">
                    <span class="w-6 h-6 rounded-full bg-espresso text-on-espresso inline-flex items-center justify-center font-display text-[11px] font-semibold shrink-0" aria-hidden="true">
                        {{ $simInitials ?: 'C' }}
                    </span>
                    <label for="sandbox-customer-name" class="text-xs font-medium text-on-surface-variant">Simulating:</label>
                    <input
                        id="sandbox-customer-name"
                        type="text"
                        wire:model.live.debounce.300ms="sandboxCustomerName"
                        autocomplete="given-name"
                        placeholder="Maria"
                        class="w-24 bg-transparent border-0 text-base sm:text-xs font-semibold text-on-surface focus:outline-none"
                    />
                </div>

                <!-- Active Status / Gemini Model Pill -->
                @if($sandboxHumanTakeover)
                    <span role="status" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1 rounded-full bg-amber-container text-on-amber-container text-xs font-semibold">
                        <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-amber-accent"></span>
                        <span>Human Takeover Active</span>
                    </span>
                @else
                    <span role="status" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1 rounded-full bg-surface-container border border-outline-variant text-on-surface-variant font-mono text-xs font-medium">
                        <svg aria-hidden="true" class="w-3.5 h-3.5 text-primary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        <span>{{ $modelName }}</span>
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="toggleSandboxHumanTakeover"
                    class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl border text-xs font-semibold transition cursor-pointer {{ $sandboxHumanTakeover ? 'border-emerald-live/25 bg-live-container text-on-live-container hover:bg-live-container/80' : 'border-amber-accent/25 bg-amber-container text-on-amber-container hover:bg-amber-container/80' }}"
                >
                    {{ $sandboxHumanTakeover ? 'Resume AI' : 'Simulate Handover' }}
                </button>

                <button
                    type="button"
                    wire:click="resetSandbox"
                    @disabled(empty($sandboxMessages) && ! $sandboxHumanTakeover && $sandboxError === null)
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-xl bg-surface-card border border-outline-variant text-sm font-medium text-on-surface hover:bg-surface-container disabled:opacity-50 transition cursor-pointer"
                >
                    <svg aria-hidden="true" class="w-4 h-4 text-on-surface-variant" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Reset Chat</span>
                </button>
            </div>
        </div>

        <!-- Warm Alabaster Chat Viewport -->
        <div
            x-ref="chatViewport"
            x-effect="$wire.sandboxMessages.length; scrollToBottom()"
            class="bg-surface px-4 sm:px-6 py-6 min-h-[380px] max-h-[540px] overflow-y-auto custom-scroller"
        >
            @php
                $singleImageMap = \App\Models\ReplyTemplate::singleImageAssetMap();
            @endphp
            @forelse($sandboxMessages as $index => $msg)
                @php
                    $msgType = $msg['type'] ?? 'text';
                    $prevMsg = $sandboxMessages[$index - 1] ?? null;
                    $nextMsg = $sandboxMessages[$index + 1] ?? null;
                    $isFirstInGroup = ! $prevMsg || $prevMsg['role'] !== $msg['role'];
                    $isLastInGroup = ! $nextMsg || $nextMsg['role'] !== $msg['role'];
                    $showTimeDivider = $isFirstInGroup && (! $prevMsg || ($prevMsg['timestamp'] ?? '') !== ($msg['timestamp'] ?? ''));
                @endphp

                @if($showTimeDivider && ! empty($msg['timestamp']))
                    <div class="text-center font-mono text-xs text-on-surface-variant {{ $index === 0 ? 'mb-4' : 'my-4' }} tabular-nums">
                        {{ $msg['timestamp'] }}
                    </div>
                @endif

                @if($msg['role'] === 'user')
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-start gap-1 max-w-[85%] sm:max-w-[75%] {{ $isFirstInGroup ? 'mt-4' : 'mt-1.5' }}">
                        <div class="bg-surface-card border border-outline-variant rounded-2xl px-4 py-3 shadow-2xs">
                            @if($isFirstInGroup)
                                <p class="text-xs font-semibold text-on-surface mb-1">{{ $simName }}</p>
                            @endif
                            <div class="text-sm leading-relaxed text-on-surface whitespace-pre-line text-pretty">{{ $msg['content'] }}</div>
                        </div>
                        @if($isLastInGroup)
                            <span class="font-mono text-xs text-on-surface-variant px-1">Simulated &bull; {{ $msg['timestamp'] ?? 'Just now' }}</span>
                        @endif
                    </div>
                @elseif(isset($singleImageMap[$msgType]))
                    @php $singleImage = $singleImageMap[$msgType]; @endphp
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-end gap-1.5 {{ $isFirstInGroup ? 'mt-4' : 'mt-1.5' }}">
                        <a href="{{ asset('images/packages/'.$singleImage['file']) }}" target="_blank" rel="noopener" class="group block max-w-[240px] rounded-2xl overflow-hidden border border-outline-variant bg-surface-card shadow-2xs p-1.5">
                            <img src="{{ asset('images/packages/'.$singleImage['file']) }}" alt="{{ $singleImage['alt'] }}" class="w-full h-56 object-cover rounded-xl group-hover:scale-[1.02] motion-reduce:transform-none transition duration-200" />
                            <span class="visually-hidden">{{ $singleImage['alt'] }} (opens in new tab)</span>
                        </a>
                        @if($isLastInGroup)
                            <div class="flex flex-wrap items-center gap-2 px-1">
                                <span class="font-mono text-xs text-on-surface-variant">áscents AI &bull; {{ $modelName }}</span>
                                @if(! empty($msg['handover_triggered']))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-container px-2.5 py-0.5 text-[11px] font-semibold text-on-amber-container">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-accent" aria-hidden="true"></span>
                                        Handover triggered: Human Takeover
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                @elseif($msgType === 'package_images')
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-end gap-1.5 {{ $isFirstInGroup ? 'mt-4' : 'mt-1.5' }}">
                        <div class="max-w-[92%] sm:max-w-[82%] rounded-2xl bg-espresso p-3 shadow-2xs grid grid-cols-2 sm:grid-cols-5 gap-2">
                            @foreach([
                                ['perfume-bar.jpg', 'Perfume Bar Package', '1. Perfume Bar'],
                                ['home-spray-bar.jpg', 'Home Spray Bar Package', '2. Home Spray'],
                                ['best-seller-scents.jpg', 'Best Seller Scents', '3. Scents'],
                                ['bottle-showcase.jpg', 'Bottle Showcase', '4. Bottles'],
                                ['connect-with-us.jpg', 'Connect With Us', '5. Socials'],
                            ] as [$file, $alt, $caption])
                                <a href="{{ asset('images/packages/'.$file) }}" target="_blank" rel="noopener" class="group block rounded-xl overflow-hidden bg-surface-card border border-outline-variant">
                                    <img src="{{ asset('images/packages/'.$file) }}" alt="{{ $alt }}" class="w-full h-28 object-cover group-hover:scale-[1.03] motion-reduce:transform-none transition duration-200" />
                                    <div class="px-2 py-1.5 text-[11px] font-semibold text-on-surface text-center truncate">
                                        {{ $caption }}<span class="visually-hidden"> (opens in new tab)</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        @if($isLastInGroup)
                            <div class="flex flex-wrap items-center gap-2 px-1">
                                <span class="font-mono text-xs text-on-surface-variant">áscents AI &bull; {{ $modelName }}</span>
                                @if(! empty($msg['handover_triggered']))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-container px-2.5 py-0.5 text-[11px] font-semibold text-on-amber-container">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-accent" aria-hidden="true"></span>
                                        Handover triggered: Human Takeover
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                @else
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-end gap-1.5 {{ $isFirstInGroup ? 'mt-4' : 'mt-1.5' }}">
                        <div class="max-w-[88%] sm:max-w-[78%] bg-espresso text-white rounded-2xl px-4 py-3 shadow-2xs space-y-1.5">
                            @if($isFirstInGroup || ! empty($msg['handover_triggered']))
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-on-espresso">áscents AI</p>
                                    @if(! empty($msg['handover_triggered']))
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-container px-2.5 py-0.5 text-[11px] font-semibold text-on-amber-container">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-accent" aria-hidden="true"></span>
                                            Handover triggered: Human Takeover
                                        </span>
                                    @endif
                                </div>
                            @endif
                            <div class="text-sm leading-relaxed text-white whitespace-pre-line text-pretty">{{ $msg['content'] }}</div>
                        </div>
                        @if($isLastInGroup)
                            <span class="font-mono text-xs text-on-surface-variant px-1">{{ $modelName }}</span>
                        @endif
                    </div>
                @endif
            @empty
                <div x-show="!pendingMessage" class="h-full min-h-[280px] flex flex-col items-center justify-center text-center px-4">
                    <div class="w-12 h-12 rounded-full bg-espresso text-on-espresso flex items-center justify-center mb-3" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                    </div>
                    <p class="font-display text-base font-semibold text-on-surface">Start a Test Conversation</p>
                    <p class="text-sm text-on-surface-variant mt-1 max-w-md">
                        Send a sample inquiry below or tap a quick prompt to preview multi-bubble replies, catalog flyers, quotations, and Human Takeover triggers.
                    </p>
                </div>
            @endforelse

            <!-- Instant Optimistic Customer Bubble & AI Typing Indicator -->
            <template x-if="pendingMessage">
                <div>
                    <div class="flex flex-col items-start gap-1 max-w-[85%] sm:max-w-[75%] mt-4">
                        <div class="bg-surface-card border border-outline-variant rounded-2xl px-4 py-3 shadow-2xs">
                            <p class="text-xs font-semibold text-on-surface mb-1">{{ $simName }}</p>
                            <div class="text-sm leading-relaxed text-on-surface whitespace-pre-line" x-text="pendingMessage"></div>
                        </div>
                    </div>

                    <div
                        x-show="isSending && !$wire.sandboxHumanTakeover && $wire.isEnabled"
                        role="status"
                        aria-live="polite"
                        class="flex flex-col items-end mt-4"
                    >
                        <div class="inline-flex items-center gap-1.5 rounded-2xl bg-espresso text-on-espresso px-4 py-3">
                            <span class="w-1.5 h-1.5 rounded-full bg-on-espresso animate-bounce motion-reduce:animate-none" style="animation-delay: 0ms" aria-hidden="true"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-on-espresso animate-bounce motion-reduce:animate-none" style="animation-delay: 150ms" aria-hidden="true"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-on-espresso animate-bounce motion-reduce:animate-none" style="animation-delay: 300ms" aria-hidden="true"></span>
                            <span class="visually-hidden">áscents AI is typing a reply</span>
                        </div>
                        <div class="mt-1 font-mono text-xs text-on-surface-variant">áscents AI is typing...</div>
                    </div>
                </div>
            </template>

            @if($sandboxHumanTakeover)
                <div role="status" class="mt-4 rounded-xl bg-amber-container/80 border border-amber-accent/30 p-4 text-xs text-on-amber-container flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-sm">Human Takeover Active for This Thread</p>
                        <p class="mt-0.5">
                            New customer messages will appear on the left without an AI auto-reply.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" wire:click="toggleSandboxHumanTakeover" class="min-h-[40px] rounded-xl bg-emerald-live hover:bg-on-live-container px-3.5 py-2 text-xs font-semibold text-white cursor-pointer">
                            Resume AI
                        </button>
                        <button type="button" wire:click="resetSandbox" class="min-h-[40px] rounded-xl border border-amber-accent/30 bg-surface-card hover:bg-surface-container px-3.5 py-2 text-xs font-semibold text-on-surface cursor-pointer">
                            Reset Chat
                        </button>
                    </div>
                </div>
            @endif

            @if($sandboxError)
                <div role="alert" class="mt-4 rounded-xl bg-rose-container border border-rose-alert/25 p-4 text-xs text-on-rose-container">
                    <p class="font-semibold">Sandbox Notice</p>
                    <p class="mt-0.5">{{ $sandboxError }}</p>
                </div>
            @endif
        </div>

        <!-- Bottom Composer Bar (Stitch 44px Quick Chips + 56px Rounded-Full Pill Input) -->
        <div class="px-4 sm:px-6 py-4 border-t border-outline-variant bg-surface-card flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Quick test prompts">
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Hi! How much po are your packages? Can you send your rates?')"
                    class="inline-flex items-center min-h-[44px] px-3.5 py-1.5 rounded-full bg-surface-container border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container-high transition cursor-pointer"
                >
                    First Inquiry + Photos
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Can I get a quotation for Premium 10ml for 100 pax? Our event is on March 20, 2027.')"
                    class="inline-flex items-center min-h-[44px] px-3.5 py-1.5 rounded-full bg-surface-container border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container-high transition cursor-pointer"
                >
                    100 Pax Quotation
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('What are your Best Seller Scents for the Perfume Bar and 50ml Home Spray Bar?')"
                    class="inline-flex items-center min-h-[44px] px-3.5 py-1.5 rounded-full bg-surface-container border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container-high transition cursor-pointer"
                >
                    Best Seller Scents
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('We want to lock in our event date on December 12 and pay the 50% downpayment now. Where do we send payment?')"
                    class="inline-flex items-center min-h-[44px] px-3.5 py-1.5 rounded-full bg-amber-container border border-amber-accent/25 text-xs font-semibold text-on-amber-container hover:bg-amber-container/80 transition cursor-pointer"
                >
                    50% Downpayment / Handover
                </button>
            </div>

            <form @submit.prevent="submitSandbox()" aria-label="Test Gemini prompt sandbox" class="flex flex-col gap-1.5">
                <div
                    @click="if (!$event.target.closest('button')) $refs.sandboxInput?.focus()"
                    class="composer-shell w-full min-h-[56px] flex items-end gap-2 rounded-3xl border border-outline-variant bg-surface pr-1.5 cursor-text focus-within:bg-surface-card focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15 transition"
                >
                    <label for="sandbox-prompt" class="visually-hidden">Sample customer message</label>
                    <textarea
                        id="sandbox-prompt"
                        x-ref="sandboxInput"
                        wire:model="sandboxPrompt"
                        rows="1"
                        enterkeyhint="send"
                        required
                        x-data="{
                            resize() {
                                $el.style.height = 'auto';
                                $el.style.height = Math.min(Math.max($el.scrollHeight, 54), 144) + 'px';
                            }
                        }"
                        x-init="resize(); $watch('$wire.sandboxPrompt', () => $nextTick(() => resize()))"
                        @input="resize()"
                        @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); submitSandbox(); }"
                        @error('sandboxPrompt') aria-invalid="true" aria-describedby="sandbox-prompt-error" @enderror
                        placeholder="Type a simulated customer message as {{ $simName }}..."
                        class="composer-input block w-full flex-1 min-h-[54px] max-h-36 resize-none bg-transparent pl-5 pr-2 py-3.5 sm:py-4 text-base sm:text-sm leading-6 sm:leading-5 text-on-surface placeholder:text-on-surface-variant focus:outline-none overflow-y-auto custom-scroller"
                    ></textarea>

                    <button
                        type="submit"
                        :disabled="isSending"
                        aria-label="Send simulated message"
                        class="my-1.5 inline-flex items-center justify-center w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-primary hover:bg-primary-hover text-white shadow-2xs disabled:opacity-60 transition cursor-pointer shrink-0"
                    >
                        <svg aria-hidden="true" x-show="!isSending" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                        </svg>
                        <template x-if="isSending">
                            <progress aria-label="Sending test message" class="loading-spinner text-white"></progress>
                        </template>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between px-3 text-xs text-on-surface-variant">
                    <span>Press <kbd class="font-mono text-on-surface">Enter</kbd> to send &bull; <kbd class="font-mono text-on-surface">Shift + Enter</kbd> for new line</span>
                    @error('sandboxPrompt')
                        <p id="sandbox-prompt-error" class="text-xs text-rose-alert font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </form>
        </div>
    </section>
    @endif
</div>
