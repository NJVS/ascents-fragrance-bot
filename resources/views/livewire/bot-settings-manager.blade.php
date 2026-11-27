<div class="space-y-6">
    @if(in_array($mode, ['full', 'kill-switch'], true))
    <!-- Global Bot Kill-Switch & Model Card -->
    <section aria-labelledby="global-bot-heading" class="bg-white rounded-2xl border border-stone-200/80 shadow-sm p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $isEnabled ? 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-600 ring-1 ring-rose-200' }}">
                    @if($isEnabled)
                        <svg aria-hidden="true" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                    @else
                        <svg aria-hidden="true" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 id="global-bot-heading" class="text-base font-semibold text-stone-900">Global AI Auto-Responder</h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isEnabled ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20' }}">
                            <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full {{ $isEnabled ? 'bg-emerald-500 animate-pulse motion-reduce:animate-none' : 'bg-rose-500' }}"></span>
                            {{ $isEnabled ? 'LIVE' : 'KILL-SWITCH ON' }}
                        </span>
                    </div>
                    <p class="text-sm text-stone-500 mt-1">
                        Master switch for all incoming Facebook Messenger &amp; Instagram DM webhooks (<code class="font-mono text-xs">bot_settings.is_enabled</code>).
                    </p>
                </div>
            </div>

            <!-- Native Accessible Switch Control (opens confirmation dialog before toggling) -->
            <label for="global-bot-switch" class="inline-flex items-center gap-3 self-end sm:self-center cursor-pointer py-1">
                <span class="text-xs font-medium uppercase tracking-wider {{ $isEnabled ? 'text-emerald-700' : 'text-stone-500' }}">
                    {{ $isEnabled ? 'Bot Enabled' : 'Bot Disabled' }}
                </span>
                <input
                    id="global-bot-switch"
                    type="checkbox"
                    switch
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
            <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between {{ $isEnabled ? 'bg-rose-50/70' : 'bg-emerald-50/70' }}">
                    <div class="flex items-center gap-2.5">
                        <span aria-hidden="true" class="inline-flex items-center justify-center w-8 h-8 rounded-xl {{ $isEnabled ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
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
                        <h1 id="kill-switch-dialog-title" class="text-sm font-bold text-stone-900">
                            {{ $isEnabled ? 'Pause Global AI Auto-Responder?' : 'Re-enable Global AI Auto-Responder?' }}
                        </h1>
                    </div>
                    <button
                        type="button"
                        command="close"
                        commandfor="kill-switch-confirm-dialog"
                        wire:click="cancelToggleConfirmation"
                        aria-label="Close confirmation dialog"
                        class="text-stone-500 hover:text-stone-800 text-lg leading-none px-1.5 py-1 cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-xs leading-relaxed text-stone-600">
                        @if($isEnabled)
                            Engaging the kill-switch will immediately <strong>stop all automated Gemini AI replies</strong> for incoming Facebook Messenger and Instagram DM messages until you turn the bot back on.
                        @else
                            Enabling the bot will immediately <strong>resume automated Gemini AI replies</strong> for incoming Facebook Messenger and Instagram DM messages (threads marked for Human Takeover will remain paused).
                        @endif
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-stone-100">
                        <button
                            type="button"
                            autofocus
                            command="close"
                            commandfor="kill-switch-confirm-dialog"
                            wire:click="cancelToggleConfirmation"
                            class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="confirmToggleBotStatus"
                            class="rounded-xl px-4 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer {{ $isEnabled ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}"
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
                class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-amber-50/90 border border-amber-200 px-4 py-2.5 text-xs font-medium text-amber-900"
            >
                <div class="flex items-center gap-2">
                    <svg aria-hidden="true" class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ $statusMessage }}</span>
                </div>
                <button
                    type="button"
                    wire:click="$set('statusMessage', null)"
                    aria-label="Dismiss status message"
                    class="text-amber-700 hover:text-amber-900 px-1 cursor-pointer"
                >
                    &times;
                </button>
            </div>
        @endif
    </section>
    @endif

    @if(in_array($mode, ['full', 'prompt'], true))
    <!-- System Prompt Editor Form -->
    <form wire:submit="saveSettings" aria-labelledby="system-prompt-heading" class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-stone-50/50">
            <div>
                <h2 id="system-prompt-heading" class="text-sm font-semibold text-stone-900 uppercase tracking-wider">
                    áscents FRAGRANCE System Prompt &amp; Knowledge Base
                </h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Defines booth packages, scent accords, pricing tiers, and human handover instructions sent via <code class="font-mono">systemInstruction</code>.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <label for="modelName" class="text-xs font-medium text-stone-600">Gemini Model:</label>
                <input
                    id="modelName"
                    type="text"
                    wire:model="modelName"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    @error('modelName') aria-invalid="true" aria-describedby="model-name-error" @enderror
                    class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-mono text-stone-800 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                    placeholder="gemini-3.5-flash-lite"
                />
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label for="systemPrompt" class="visually-hidden">System Prompt &amp; Knowledge Base</label>
                <textarea
                    id="systemPrompt"
                    wire:model="systemPrompt"
                    rows="16"
                    required
                    @error('systemPrompt') aria-invalid="true" aria-describedby="system-prompt-error" @enderror
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/40 p-4 font-mono text-base sm:text-xs leading-relaxed text-stone-800 shadow-inner focus:bg-white focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                    placeholder="Enter the system prompt for áscents FRAGRANCE..."
                ></textarea>
                @error('systemPrompt')
                    <p id="system-prompt-error" class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('modelName')
                    <p id="model-name-error" class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-stone-100 text-stone-700 font-medium">
                        Perfume &amp; Homespray Booths
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-stone-100 text-stone-700 font-medium">
                        Tiered Guest Packages (50–200+ Pax)
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-stone-100 text-stone-700 font-medium">
                        5 Scent Accords
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-medium">
                        Auto Handover Flag
                    </span>
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="saveSettings"
                    class="inline-flex items-center gap-2 rounded-xl bg-stone-900 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-stone-800 disabled:opacity-60 transition cursor-pointer"
                >
                    <svg aria-hidden="true" wire:loading.remove wire:target="saveSettings" class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <progress wire:loading wire:target="saveSettings" aria-label="Saving system prompt" class="loading-spinner text-amber-400"></progress>
                    <span wire:loading.remove wire:target="saveSettings">Save System Prompt</span>
                    <span wire:loading wire:target="saveSettings">Saving...</span>
                </button>
            </div>
        </div>
    </form>
    @endif

    @if(in_array($mode, ['full', 'sandbox'], true))
    <!-- Meta Business Suite Style Test Prompt Sandbox -->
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
        class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden flex flex-col"
    >
        <!-- Sandbox Header -->
        <div class="px-6 py-4 border-b border-stone-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                @php
                    $simName = trim($sandboxCustomerName) !== '' ? trim($sandboxCustomerName) : 'Customer';
                    $simInitials = collect(explode(' ', $simName))
                        ->filter()
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->take(2)
                        ->implode('');
                @endphp
                <div class="w-9 h-9 rounded-full bg-stone-900 text-amber-300 flex items-center justify-center font-semibold text-xs shrink-0" aria-hidden="true">
                    {{ $simInitials ?: 'C' }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="sandbox-heading" class="text-sm font-semibold text-stone-900">
                            Test Prompt Sandbox &mdash; {{ $simName }}
                        </h2>
                        @if($sandboxHumanTakeover)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-900">
                                <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                Human Takeover Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700">
                                <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                AI Active ({{ $modelName }})
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-stone-500 mt-0.5">
                        Meta Business Suite inbox simulation &bull; Multi-turn memory (last 10 turns)
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-[#F0F2F5]/80 px-2.5 py-1">
                    <label for="sandbox-customer-name" class="text-[11px] font-medium text-stone-500">Client:</label>
                    <input
                        id="sandbox-customer-name"
                        type="text"
                        wire:model.live.debounce.300ms="sandboxCustomerName"
                        autocomplete="given-name"
                        placeholder="Maria"
                        class="w-24 bg-transparent text-xs font-semibold text-stone-800 focus:outline-none"
                    />
                </div>

                <button
                    type="button"
                    wire:click="toggleSandboxHumanTakeover"
                    class="rounded-xl border px-3 py-1.5 text-xs font-medium transition cursor-pointer {{ $sandboxHumanTakeover ? 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100' }}"
                >
                    {{ $sandboxHumanTakeover ? 'Resume AI' : 'Simulate Human Takeover' }}
                </button>

                <button
                    type="button"
                    wire:click="resetSandbox"
                    @disabled(empty($sandboxMessages) && ! $sandboxHumanTakeover && $sandboxError === null)
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 disabled:opacity-50 px-3 py-1.5 text-xs font-semibold text-stone-700 transition cursor-pointer"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Reset Chat</span>
                </button>
            </div>
        </div>

        <!-- Meta Business Suite Clean White Chat Viewport -->
        <div
            x-ref="chatViewport"
            x-effect="$wire.sandboxMessages.length; scrollToBottom()"
            class="bg-white px-5 py-6 min-h-[340px] max-h-[500px] overflow-y-auto custom-scroller"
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
                    <div class="text-center text-[11px] font-medium text-stone-400 {{ $index === 0 ? 'mb-3' : 'my-3' }}">
                        {{ $msg['timestamp'] }}
                    </div>
                @endif

                @if($msg['role'] === 'user')
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex items-end gap-2 justify-start {{ $isFirstInGroup ? 'mt-2.5' : 'mt-1' }}">
                        <!-- Show avatar aligned beside the last bubble in a consecutive customer group -->
                        @if($isLastInGroup)
                            <div class="w-7 h-7 rounded-full bg-stone-900 text-amber-300 flex items-center justify-center font-semibold text-[10px] shrink-0" aria-hidden="true">
                                {{ $simInitials ?: 'C' }}
                            </div>
                        @else
                            <div class="w-7 shrink-0" aria-hidden="true"></div>
                        @endif

                        <div class="max-w-[75%] rounded-[18px] bg-[#F0F2F5] text-[#050505] px-3.5 py-2 text-[13px] leading-snug">
                            <div class="whitespace-pre-line">{{ $msg['content'] }}</div>
                        </div>
                    </div>
                @elseif(isset($singleImageMap[$msgType]))
                    @php $singleImage = $singleImageMap[$msgType]; @endphp
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-end {{ $isFirstInGroup ? 'mt-2.5' : 'mt-1' }}">
                        <a href="{{ asset('images/packages/'.$singleImage['file']) }}" target="_blank" rel="noopener" class="group block max-w-[230px] rounded-2xl overflow-hidden border border-stone-200 bg-white shadow-2xs">
                            <img src="{{ asset('images/packages/'.$singleImage['file']) }}" alt="{{ $singleImage['alt'] }}" class="w-full h-56 object-cover group-hover:scale-[1.02] motion-reduce:transform-none transition duration-200" />
                            <span class="visually-hidden">{{ $singleImage['alt'] }} (opens in new tab)</span>
                        </a>
                        @if($isLastInGroup)
                            <div class="mt-1 text-[11px] text-stone-500 flex items-center gap-1.5">
                                <span>Sent by <strong class="font-semibold text-stone-700">áscents AI</strong></span>
                                @if(! empty($msg['handover_triggered']))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-900">Human Takeover Triggered</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @elseif($msgType === 'package_images')
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-end {{ $isFirstInGroup ? 'mt-2.5' : 'mt-1' }}">
                        <div class="max-w-[85%] rounded-2xl border border-stone-200 bg-[#F0F2F5]/60 p-2 grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                            @foreach([
                                ['perfume-bar.jpg', 'Perfume Bar Package', '1. Perfume Bar'],
                                ['home-spray-bar.jpg', 'Home Spray Bar Package', '2. Home Spray'],
                                ['best-seller-scents.jpg', 'Best Seller Scents', '3. Scents'],
                                ['bottle-showcase.jpg', 'Bottle Showcase', '4. Bottles'],
                                ['connect-with-us.jpg', 'Connect With Us', '5. Socials'],
                            ] as [$file, $alt, $caption])
                                <a href="{{ asset('images/packages/'.$file) }}" target="_blank" rel="noopener" class="group block rounded-xl overflow-hidden border border-stone-200 bg-white">
                                    <img src="{{ asset('images/packages/'.$file) }}" alt="{{ $alt }}" class="w-full h-28 object-cover group-hover:scale-[1.03] motion-reduce:transform-none transition duration-200" />
                                    <div class="px-1.5 py-1 text-[10px] font-medium text-stone-700 text-center truncate">
                                        {{ $caption }}<span class="visually-hidden"> (opens in new tab)</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        @if($isLastInGroup)
                            <div class="mt-1 text-[11px] text-stone-500 flex items-center gap-1.5">
                                <span>Sent by <strong class="font-semibold text-stone-700">áscents AI</strong></span>
                                @if(! empty($msg['handover_triggered']))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-900">Human Takeover Triggered</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @else
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex flex-col items-end {{ $isFirstInGroup ? 'mt-2.5' : 'mt-1' }}">
                        <div class="max-w-[75%] rounded-[18px] bg-[#8B2CF5] text-white px-3.5 py-2 text-[13px] leading-snug shadow-2xs">
                            <div class="whitespace-pre-line">{{ $msg['content'] }}</div>
                        </div>
                        @if($isLastInGroup)
                            <div class="mt-1 text-[11px] text-stone-500 flex items-center gap-1.5">
                                <span>Sent by <strong class="font-semibold text-stone-700">áscents AI</strong></span>
                                @if(! empty($msg['handover_triggered']))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-900">Human Takeover Triggered</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            @empty
                <div x-show="!pendingMessage" class="h-full min-h-[260px] flex flex-col items-center justify-center text-center px-4">
                    <div class="w-11 h-11 rounded-full bg-[#8B2CF5]/10 text-[#8B2CF5] flex items-center justify-center mb-3" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-800">Start a Meta Business Suite Test Conversation</p>
                    <p class="text-xs text-stone-500 mt-1 max-w-md">
                        Send a sample inquiry below (or pick a quick prompt) to preview multi-bubble replies, catalog attachments, quotations, and Human Takeover.
                    </p>
                </div>
            @endforelse

            <!-- Instant Optimistic Customer Bubble & AI Typing Indicator -->
            <template x-if="pendingMessage">
                <div>
                    <div class="flex items-end gap-2 justify-start mt-2.5">
                        <div class="w-7 h-7 rounded-full bg-stone-900 text-amber-300 flex items-center justify-center font-semibold text-[10px] shrink-0" aria-hidden="true">
                            {{ $simInitials ?: 'C' }}
                        </div>
                        <div class="max-w-[75%] rounded-[18px] bg-[#F0F2F5] text-[#050505] px-3.5 py-2 text-[13px] leading-snug">
                            <div class="whitespace-pre-line" x-text="pendingMessage"></div>
                        </div>
                    </div>

                    <div
                        x-show="isSending && !$wire.sandboxHumanTakeover && $wire.isEnabled"
                        role="status"
                        aria-live="polite"
                        class="flex flex-col items-end mt-2.5"
                    >
                        <div class="inline-flex items-center gap-1.5 rounded-[18px] bg-[#8B2CF5]/12 text-[#8B2CF5] px-3.5 py-2.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#8B2CF5] animate-bounce motion-reduce:animate-none" style="animation-delay: 0ms" aria-hidden="true"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-[#8B2CF5] animate-bounce motion-reduce:animate-none" style="animation-delay: 150ms" aria-hidden="true"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-[#8B2CF5] animate-bounce motion-reduce:animate-none" style="animation-delay: 300ms" aria-hidden="true"></span>
                            <span class="visually-hidden">áscents AI is typing a reply</span>
                        </div>
                        <div class="mt-1 text-[11px] text-stone-400">áscents AI is typing...</div>
                    </div>
                </div>
            </template>

            @if($sandboxHumanTakeover)
                <div role="status" class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold">Human Takeover Active for This Thread</p>
                        <p class="text-[11px] text-amber-800 mt-0.5">
                            New customer messages will appear on the left without an AI auto-reply.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" wire:click="toggleSandboxHumanTakeover" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-[11px] font-semibold text-white cursor-pointer">
                            Resume AI
                        </button>
                        <button type="button" wire:click="resetSandbox" class="rounded-lg border border-amber-300 bg-white hover:bg-amber-100 px-3 py-1.5 text-[11px] font-semibold text-amber-900 cursor-pointer">
                            Reset Chat
                        </button>
                    </div>
                </div>
            @endif

            @if($sandboxError)
                <div role="alert" class="mt-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                    <p class="font-semibold">Sandbox Notice</p>
                    <p class="mt-0.5">{{ $sandboxError }}</p>
                </div>
            @endif
        </div>

        <!-- Meta Business Suite Auto-Growing Textarea Composer -->
        <div class="px-5 py-3.5 border-t border-stone-200 bg-white space-y-2.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-medium text-stone-400 mr-1">Quick prompts:</span>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Hi! How much po are your packages? Can you send your rates?')"
                    class="text-[11px] px-2.5 py-1 rounded-full bg-[#F0F2F5] hover:bg-[#8B2CF5]/10 hover:text-[#8B2CF5] text-stone-700 transition cursor-pointer"
                >
                    First Inquiry + Photos
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Can I get a quotation for Premium 10ml for 100 pax? Our event is on March 20, 2027.')"
                    class="text-[11px] px-2.5 py-1 rounded-full bg-[#F0F2F5] hover:bg-[#8B2CF5]/10 hover:text-[#8B2CF5] text-stone-700 transition cursor-pointer"
                >
                    100 Pax Quotation
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('What are your Best Seller Scents for the Perfume Bar and 50ml Home Spray Bar?')"
                    class="text-[11px] px-2.5 py-1 rounded-full bg-[#F0F2F5] hover:bg-[#8B2CF5]/10 hover:text-[#8B2CF5] text-stone-700 transition cursor-pointer"
                >
                    Best Seller Scents
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('We want to lock in our event date on December 12 and pay the 50% downpayment now. Where do we send payment?')"
                    class="text-[11px] px-2.5 py-1 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 transition cursor-pointer"
                >
                    50% Downpayment / Handover
                </button>
            </div>

            <form @submit.prevent="submitSandbox()" aria-label="Test Gemini prompt sandbox" class="space-y-1.5">
                <div class="flex items-end gap-2 rounded-2xl border border-stone-200 bg-[#F0F2F5]/75 px-3.5 py-2 focus-within:bg-white focus-within:border-[#8B2CF5] focus-within:ring-2 focus-within:ring-[#8B2CF5]/15 transition">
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
                                $el.style.height = Math.min($el.scrollHeight, 144) + 'px';
                            }
                        }"
                        x-init="resize(); $watch('$wire.sandboxPrompt', () => $nextTick(() => resize()))"
                        @input="resize()"
                        @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); submitSandbox(); }"
                        @error('sandboxPrompt') aria-invalid="true" aria-describedby="sandbox-prompt-error" @enderror
                        placeholder="Reply as {{ $simName }}... (Enter to send, Shift+Enter for new line)"
                        class="flex-1 resize-none bg-transparent py-1 text-base sm:text-[13px] leading-snug text-stone-900 placeholder-stone-500 focus:outline-none max-h-36 overflow-y-auto custom-scroller"
                    ></textarea>

                    <button
                        type="submit"
                        :disabled="isSending"
                        aria-label="Send message"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#8B2CF5] hover:bg-[#7A20E0] text-white shadow-xs disabled:opacity-60 transition cursor-pointer shrink-0"
                    >
                        <svg aria-hidden="true" x-show="!isSending" class="w-4 h-4 translate-x-[1px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                        </svg>
                        <template x-if="isSending">
                            <progress aria-label="Sending test message" class="loading-spinner"></progress>
                        </template>
                    </button>
                </div>

                <div class="flex items-center justify-between px-1 text-[11px] text-stone-400">
                    <span>Press <kbd class="font-mono text-stone-500">Enter</kbd> to send &bull; <kbd class="font-mono text-stone-500">Shift + Enter</kbd> for new line</span>
                    @error('sandboxPrompt')
                        <p id="sandbox-prompt-error" class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </form>
        </div>
    </section>
    @endif
</div>
