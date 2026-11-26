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
    <!-- Multi-Turn Test Prompt Sandbox Chatbox -->
    <section aria-labelledby="sandbox-heading" class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden flex flex-col">
        <!-- Sandbox Header -->
        <div class="px-6 py-4 border-b border-stone-100 bg-gradient-to-r from-amber-50/70 via-stone-50 to-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span aria-hidden="true" class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-amber-600 text-white text-xs font-bold">AI</span>
                    <h2 id="sandbox-heading" class="text-sm font-semibold text-stone-900 uppercase tracking-wider">Test Prompt Sandbox</h2>
                    @if($sandboxHumanTakeover)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-900 ring-1 ring-amber-300">
                            <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                            Human Takeover Active
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-600/20">
                            <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            AI Responding ({{ $modelName }})
                        </span>
                    @endif
                </div>
                <p class="text-xs text-stone-500 mt-0.5">
                    Simulate a full multi-turn Messenger/Instagram conversation (up to last 10 messages context) and test automatic Human Takeover transitions.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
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

        <!-- Chat Thread Viewport -->
        <div
            x-data
            x-effect="$wire.sandboxMessages.length; $nextTick(() => { $el.scrollTop = $el.scrollHeight; })"
            class="bg-stone-50/70 p-6 min-h-[320px] max-h-[480px] overflow-y-auto custom-scroller space-y-4"
        >
            @forelse($sandboxMessages as $index => $msg)
                @if($msg['role'] === 'user')
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex justify-start">
                        <div class="max-w-[82%] rounded-2xl rounded-bl-xs bg-white border border-stone-200 px-4 py-3 text-xs leading-relaxed text-stone-800 shadow-2xs">
                            <div class="flex items-center justify-between gap-4 mb-1 text-[10px] text-stone-400">
                                <span class="font-semibold uppercase text-stone-600">
                                    {{ trim($sandboxCustomerName) !== '' ? $sandboxCustomerName : 'Customer' }}
                                </span>
                                <span>{{ $msg['timestamp'] }}</span>
                            </div>
                            <div class="whitespace-pre-line">{{ $msg['content'] }}</div>
                        </div>
                    </div>
                @else
                    @php
                        $cleanMsgDisplay = str_replace('[HUMAN_HANDOVER_REQUIRED]', '', $msg['content']);
                        $msgSegments = explode('[SEND_PACKAGE_IMAGES]', $cleanMsgDisplay, 2);
                        $msgBeforeImages = trim($msgSegments[0] ?? '');
                        $msgAfterImages = trim($msgSegments[1] ?? '');
                    @endphp
                    <div wire:key="sandbox-msg-{{ $index }}" class="flex justify-end">
                        <div class="max-w-[88%] rounded-2xl rounded-br-xs bg-stone-900 text-stone-100 p-4 space-y-3 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-800 pb-2 text-[10px]">
                                <span class="font-semibold uppercase tracking-wider text-amber-400">
                                    áscents AI &bull; {{ $msg['timestamp'] }}
                                </span>
                                <div class="flex items-center gap-1.5">
                                    @if(! empty($msg['has_images']))
                                        <span class="rounded-full bg-emerald-500/20 px-2 py-0.5 text-[10px] font-medium text-emerald-300 ring-1 ring-emerald-400/30">
                                            Catalogue + 5 Posters
                                        </span>
                                    @endif
                                    @if(! empty($msg['handover_triggered']))
                                        <span class="rounded-full bg-amber-500/20 px-2 py-0.5 text-[10px] font-medium text-amber-300 ring-1 ring-amber-400/30">
                                            Human Takeover Triggered
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($msgBeforeImages !== '')
                                <div class="text-xs leading-relaxed whitespace-pre-line text-stone-200">{{ $msgBeforeImages }}</div>
                            @endif

                            @if(! empty($msg['has_images']))
                                <div class="max-w-[220px]">
                                    <a href="{{ asset('images/packages/catalogue-cover.jpg') }}" target="_blank" rel="noopener" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950">
                                        <img src="{{ asset('images/packages/catalogue-cover.jpg') }}" alt="Perfume Bar for Events Catalogue Cover" class="w-full h-48 object-cover group-hover:scale-105 motion-reduce:transform-none transition duration-200" />
                                        <div class="px-2 py-1 text-[10px] font-medium text-amber-300 text-center">
                                            Catalogue Cover<span class="visually-hidden"> (opens in new tab)</span>
                                        </div>
                                    </a>
                                </div>
                            @endif

                            @if($msgAfterImages !== '')
                                <div class="text-xs leading-relaxed whitespace-pre-line text-stone-200 bg-stone-800/70 rounded-xl p-3 border border-stone-700/70">{{ $msgAfterImages }}</div>
                            @endif

                            @if(! empty($msg['has_images']))
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1">
                                    @foreach([
                                        ['perfume-bar.jpg', 'Perfume Bar Package', '1. Perfume Bar'],
                                        ['home-spray-bar.jpg', 'Home Spray Bar Package', '2. Home Spray'],
                                        ['best-seller-scents.jpg', 'Best Seller Scents', '3. Scents'],
                                        ['bottle-showcase.jpg', 'Bottle Showcase', '4. Bottles'],
                                        ['connect-with-us.jpg', 'Connect With Us', '5. Socials'],
                                    ] as [$file, $alt, $caption])
                                        <a href="{{ asset('images/packages/'.$file) }}" target="_blank" rel="noopener" class="group block rounded-lg overflow-hidden border border-stone-700 bg-stone-950">
                                            <img src="{{ asset('images/packages/'.$file) }}" alt="{{ $alt }}" class="w-full h-28 object-cover group-hover:scale-105 motion-reduce:transform-none transition duration-200" />
                                            <div class="px-1.5 py-1 text-[10px] font-medium text-stone-300 text-center truncate">
                                                {{ $caption }}<span class="visually-hidden"> (opens in new tab)</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @empty
                <div class="h-full min-h-[240px] flex flex-col items-center justify-center text-center px-4">
                    <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mb-3" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-800">Start a Simulated Customer Conversation</p>
                    <p class="text-xs text-stone-500 mt-1 max-w-md">
                        Send multiple follow-up messages below to test multi-turn memory, package quotations, early-bird date checks, and automatic Human Takeover handoff.
                    </p>
                </div>
            @endforelse

            @if($sandboxHumanTakeover)
                <div role="status" class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold">Human Takeover Active for This Thread</p>
                        <p class="text-[11px] text-amber-800 mt-0.5">
                            New customer messages will be logged without an AI auto-reply—just like in production.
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
                <div role="alert" class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                    <p class="font-semibold">Sandbox Notice</p>
                    <p class="mt-0.5">{{ $sandboxError }}</p>
                </div>
            @endif
        </div>

        <!-- Chat Composer & Quick Follow-Up Presets -->
        <div class="p-5 border-t border-stone-200 bg-white space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-stone-500">Quick prompts:</span>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Hi! How much po are your packages? Can you send your rates?')"
                    class="text-xs px-3 py-1 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 transition cursor-pointer"
                >
                    First Inquiry + Photos
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Can I get a quotation for Premium 10ml for 100 pax? Our event is on March 20, 2027.')"
                    class="text-xs px-3 py-1 rounded-full bg-stone-100 hover:bg-amber-50 hover:text-amber-800 text-stone-700 transition cursor-pointer"
                >
                    100 Pax Quotation
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('What are your Best Seller Scents for the Perfume Bar and 50ml Home Spray Bar?')"
                    class="text-xs px-3 py-1 rounded-full bg-stone-100 hover:bg-amber-50 hover:text-amber-800 text-stone-700 transition cursor-pointer"
                >
                    Best Seller Scents
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('We want to lock in our event date on December 12 and pay the 50% downpayment now. Where do we send payment?')"
                    class="text-xs px-3 py-1 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 transition cursor-pointer"
                >
                    50% Downpayment / Handover
                </button>
            </div>

            <form wire:submit="testPrompt" aria-label="Test Gemini prompt sandbox" class="flex flex-col sm:flex-row gap-3">
                <div class="sm:w-44">
                    <label for="sandbox-customer-name" class="visually-hidden">Simulated Customer First Name</label>
                    <input
                        id="sandbox-customer-name"
                        type="text"
                        wire:model="sandboxCustomerName"
                        autocomplete="given-name"
                        enterkeyhint="next"
                        placeholder="Customer Name (e.g. Maria)"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 text-base sm:text-xs font-medium text-stone-800 placeholder-stone-400 focus:bg-white focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                    />
                </div>
                <div class="flex-1">
                    <label for="sandbox-prompt" class="visually-hidden">Sample customer message</label>
                    <input
                        id="sandbox-prompt"
                        type="text"
                        wire:model="sandboxPrompt"
                        enterkeyhint="send"
                        required
                        @error('sandboxPrompt') aria-invalid="true" aria-describedby="sandbox-prompt-error" @enderror
                        placeholder="Type a customer message to continue the conversation..."
                        class="w-full rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-base sm:text-sm text-stone-800 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                    />
                </div>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="testPrompt"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-amber-700 disabled:opacity-60 transition cursor-pointer shrink-0"
                >
                    <svg aria-hidden="true" wire:loading.remove wire:target="testPrompt" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    <progress wire:loading wire:target="testPrompt" aria-label="Sending test message" class="loading-spinner"></progress>
                    <span wire:loading.remove wire:target="testPrompt">Send Message</span>
                    <span wire:loading wire:target="testPrompt">Replying...</span>
                </button>
            </form>

            @error('sandboxPrompt')
                <p id="sandbox-prompt-error" class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </section>
    @endif
</div>
