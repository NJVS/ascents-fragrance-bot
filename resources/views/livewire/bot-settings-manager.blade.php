<div class="space-y-6">
    <!-- Global Bot Kill-Switch & Model Card -->
    <div class="bg-white rounded-2xl border border-stone-200/80 shadow-sm p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $isEnabled ? 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-600 ring-1 ring-rose-200' }}">
                    @if($isEnabled)
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                    @else
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-semibold text-stone-900">Global AI Auto-Responder</h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isEnabled ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $isEnabled ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                            {{ $isEnabled ? 'LIVE' : 'KILL-SWITCH ON' }}
                        </span>
                    </div>
                    <p class="text-sm text-stone-500 mt-1">
                        Master switch for all incoming Facebook Messenger &amp; Instagram DM webhooks (`bot_settings.is_enabled`).
                    </p>
                </div>
            </div>

            <!-- Toggle Switch -->
            <div class="flex items-center gap-3 self-end sm:self-center">
                <span class="text-xs font-medium uppercase tracking-wider {{ $isEnabled ? 'text-emerald-700' : 'text-stone-400' }}">
                    {{ $isEnabled ? 'Bot Enabled' : 'Bot Disabled' }}
                </span>
                <button
                    type="button"
                    wire:click="toggleBotStatus"
                    role="switch"
                    aria-checked="{{ $isEnabled ? 'true' : 'false' }}"
                    class="relative inline-flex h-7 w-13 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-amber-600 focus:ring-offset-2 {{ $isEnabled ? 'bg-emerald-600' : 'bg-stone-300' }}"
                >
                    <span class="sr-only">Toggle Global Bot</span>
                    <span
                        aria-hidden="true"
                        class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $isEnabled ? 'translate-x-6' : 'translate-x-0' }}"
                    ></span>
                </button>
            </div>
        </div>

        @if($statusMessage)
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 4500)"
                class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-amber-50/90 border border-amber-200 px-4 py-2.5 text-xs font-medium text-amber-900"
            >
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ $statusMessage }}</span>
                </div>
                <button type="button" @click="show = false" class="text-amber-700 hover:text-amber-900">&times;</button>
            </div>
        @endif
    </div>

    <!-- System Prompt Editor Form -->
    <form wire:submit="saveSettings" class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-stone-50/50">
            <div>
                <h3 class="text-sm font-semibold text-stone-900 uppercase tracking-wider">
                    áscents FRAGRANCE System Prompt &amp; Knowledge Base
                </h3>
                <p class="text-xs text-stone-500 mt-0.5">
                    Defines booth packages, scent accords, pricing tiers, and human handover instructions sent via `systemInstruction`.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <label for="modelName" class="text-xs font-medium text-stone-600">Gemini Model:</label>
                <input
                    id="modelName"
                    type="text"
                    wire:model="modelName"
                    class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-mono text-stone-800 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                    placeholder="gemini-3.5-flash-lite"
                />
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <textarea
                    id="systemPrompt"
                    wire:model="systemPrompt"
                    rows="16"
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/40 p-4 font-mono text-xs leading-relaxed text-stone-800 shadow-inner focus:bg-white focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                    placeholder="Enter the system prompt for áscents FRAGRANCE..."
                ></textarea>
                @error('systemPrompt')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('modelName')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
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
                    class="inline-flex items-center gap-2 rounded-xl bg-stone-900 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-stone-800 focus:outline-none focus:ring-2 focus:ring-stone-900 focus:ring-offset-2 disabled:opacity-60 transition cursor-pointer"
                >
                    <svg wire:loading.remove wire:target="saveSettings" class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg wire:loading wire:target="saveSettings" class="w-4 h-4 animate-spin text-amber-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="saveSettings">Save System Prompt</span>
                    <span wire:loading wire:target="saveSettings">Saving...</span>
                </button>
            </div>
        </div>
    </form>

    <!-- Test Prompt Sandbox -->
    <div class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-100 bg-gradient-to-r from-amber-50/70 via-stone-50 to-white flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-amber-600 text-white text-xs font-bold">AI</span>
                    <h3 class="text-sm font-semibold text-stone-900 uppercase tracking-wider">Test Prompt Sandbox</h3>
                </div>
                <p class="text-xs text-stone-500 mt-0.5">
                    Simulate an incoming customer inquiry against Gemini (`{{ $modelName }}`) without messaging Facebook or Instagram.
                </p>
            </div>
            <span class="text-[11px] font-mono px-2.5 py-1 rounded-md bg-stone-100 text-stone-600">
                POST :generateContent
            </span>
        </div>

        <div class="p-6 space-y-4">
            <!-- Quick Preset Sample Questions -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-stone-500">Quick sample inquiries:</span>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Hi! How much po are your packages? Can you send your rates?')"
                    class="text-xs px-3 py-1 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 transition cursor-pointer"
                >
                    First Inquiry + Send Package Photos
                </button>
                <button
                    type="button"
                    wire:click="fillSampleQuestion('Can I get a quotation for Premium 10ml for 100 pax?')"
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

            <form wire:submit="testPrompt" class="flex flex-col sm:flex-row gap-3">
                <input
                    type="text"
                    wire:model="sandboxCustomerName"
                    placeholder="Customer First Name (e.g. Maria)"
                    title="Simulated Meta Graph API first_name (falls back to 'there')"
                    class="sm:w-44 rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 text-xs font-medium text-stone-800 placeholder-stone-400 focus:bg-white focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                />
                <input
                    type="text"
                    wire:model="sandboxPrompt"
                    placeholder="Ask a sample customer question (e.g., 'What are your rates for 100 guests and how do we lock in a date?')..."
                    class="flex-1 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-stone-800 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-600/20"
                />
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="testPrompt"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-600 focus:ring-offset-2 disabled:opacity-60 transition cursor-pointer shrink-0"
                >
                    <svg wire:loading.remove wire:target="testPrompt" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <svg wire:loading wire:target="testPrompt" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="testPrompt">Test Gemini Reply</span>
                    <span wire:loading wire:target="testPrompt">Generating...</span>
                </button>
            </form>

            @error('sandboxPrompt')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror

            @if($sandboxError)
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                    <p class="font-semibold">Sandbox Notice</p>
                    <p class="mt-1">{{ $sandboxError }}</p>
                </div>
            @endif

            @if($sandboxResponse)
                @php
                    $cleanSandboxDisplay = str_replace('[HUMAN_HANDOVER_REQUIRED]', '', $sandboxResponse);
                    $sandboxSegments = explode('[SEND_PACKAGE_IMAGES]', $cleanSandboxDisplay, 2);
                    $partBeforeImages = trim($sandboxSegments[0] ?? '');
                    $partAfterImages = trim($sandboxSegments[1] ?? '');
                @endphp
                <div class="rounded-xl bg-stone-900 text-stone-100 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-800 pb-2.5">
                        <span class="text-xs font-semibold text-amber-400 uppercase tracking-wider">
                            Gemini Response ({{ $modelName }})
                        </span>
                        <div class="flex items-center gap-2">
                            @if($sandboxImagesTriggered)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[11px] font-medium text-emerald-300 ring-1 ring-emerald-400/30">
                                    Catalogue Cover + 5 Package &amp; Social Posters Attached
                                </span>
                            @endif
                            @if($sandboxHandoverTriggered)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[11px] font-medium text-amber-300 ring-1 ring-amber-400/30">
                                    Human Handover Flag Detected
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($partBeforeImages !== '')
                        <div class="text-sm leading-relaxed whitespace-pre-line text-stone-200 bg-stone-800/70 rounded-xl p-3.5 border border-stone-700/70">{{ $partBeforeImages }}</div>
                    @endif

                    @if($sandboxImagesTriggered)
                        <!-- Catalogue Cover Image right under the first chat bubble -->
                        <div class="max-w-xs">
                            <a href="{{ asset('images/packages/catalogue-cover.jpg') }}" target="_blank" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950 shadow-sm">
                                <img src="{{ asset('images/packages/catalogue-cover.jpg') }}" alt="Perfume Bar for Events Catalogue Cover" class="w-full h-64 object-cover group-hover:scale-105 transition duration-200" />
                                <div class="px-2.5 py-1.5 text-[11px] font-medium text-amber-300 text-center">Catalogue Cover (Sent with 1st Chat)</div>
                            </a>
                        </div>
                    @endif

                    @if($partAfterImages !== '')
                        <div class="text-sm leading-relaxed whitespace-pre-line text-stone-200 bg-stone-800/70 rounded-xl p-3.5 border border-stone-700/70">{{ $partAfterImages }}</div>
                    @endif

                    @if($sandboxImagesTriggered)
                        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-3 pt-1">
                            <a href="{{ asset('images/packages/perfume-bar.jpg') }}" target="_blank" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950">
                                <img src="{{ asset('images/packages/perfume-bar.jpg') }}" alt="Perfume Bar Package" class="w-full h-48 object-cover group-hover:scale-105 transition duration-200" />
                                <div class="px-2 py-1.5 text-[11px] font-medium text-stone-300 text-center">1. Perfume Bar (5ml–30ml)</div>
                            </a>
                            <a href="{{ asset('images/packages/home-spray-bar.jpg') }}" target="_blank" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950">
                                <img src="{{ asset('images/packages/home-spray-bar.jpg') }}" alt="Home Spray Bar Package" class="w-full h-48 object-cover group-hover:scale-105 transition duration-200" />
                                <div class="px-2 py-1.5 text-[11px] font-medium text-stone-300 text-center">2. Home Spray Bar (50ml)</div>
                            </a>
                            <a href="{{ asset('images/packages/best-seller-scents.jpg') }}" target="_blank" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950">
                                <img src="{{ asset('images/packages/best-seller-scents.jpg') }}" alt="Best Seller Scents" class="w-full h-48 object-cover group-hover:scale-105 transition duration-200" />
                                <div class="px-2 py-1.5 text-[11px] font-medium text-stone-300 text-center">3. Best Seller Scents</div>
                            </a>
                            <a href="{{ asset('images/packages/bottle-showcase.jpg') }}" target="_blank" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950">
                                <img src="{{ asset('images/packages/bottle-showcase.jpg') }}" alt="Bottle Showcase" class="w-full h-48 object-cover group-hover:scale-105 transition duration-200" />
                                <div class="px-2 py-1.5 text-[11px] font-medium text-stone-300 text-center">4. Bottle Sizes Showcase</div>
                            </a>
                            <a href="{{ asset('images/packages/connect-with-us.jpg') }}" target="_blank" class="group block rounded-xl overflow-hidden border border-stone-700 bg-stone-950">
                                <img src="{{ asset('images/packages/connect-with-us.jpg') }}" alt="Connect With Us" class="w-full h-48 object-cover group-hover:scale-105 transition duration-200" />
                                <div class="px-2 py-1.5 text-[11px] font-medium text-stone-300 text-center">5. Connect With Us</div>
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

