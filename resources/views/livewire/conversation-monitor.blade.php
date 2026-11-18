<div wire:poll.10s class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden flex flex-col h-full">
    <!-- Header & Filters -->
    <div class="px-6 py-4 border-b border-stone-100 bg-stone-50/50 space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-stone-900 uppercase tracking-wider">
                    Active Customer Threads
                </h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Monitor Messenger &amp; Instagram DM threads. Pause AI per customer for manual takeover in Meta Business Suite.
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-700">
                {{ $conversations->count() }} {{ Str::plural('Thread', $conversations->count()) }}
            </span>
        </div>

        <div class="flex flex-col sm:flex-row gap-2">
            <input
                type="text"
                wire:model.live.debounce.250ms="search"
                placeholder="Search by Sender PSID..."
                class="flex-1 rounded-xl border border-stone-300 bg-white px-3.5 py-1.5 text-xs text-stone-800 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
            />
            <div class="inline-flex rounded-xl bg-stone-100 p-1 text-xs">
                <button
                    type="button"
                    wire:click="$set('filterStatus', 'all')"
                    class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterStatus === 'all' ? 'bg-white text-stone-900 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                >
                    All
                </button>
                <button
                    type="button"
                    wire:click="$set('filterStatus', 'active')"
                    class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterStatus === 'active' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                >
                    AI Active
                </button>
                <button
                    type="button"
                    wire:click="$set('filterStatus', 'paused')"
                    class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterStatus === 'paused' ? 'bg-white text-amber-700 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                >
                    Human Takeover
                </button>
            </div>
        </div>
    </div>

    <!-- Thread List -->
    <div class="divide-y divide-stone-100 max-h-[420px] overflow-y-auto">
        @forelse($conversations as $conversation)
            @php
                $isSelected = $selectedConversation && $selectedConversation->id === $conversation->id;
                $lastMessage = $conversation->latestMessage;
            @endphp
            <div
                wire:key="conv-{{ $conversation->id }}"
                class="p-4 transition hover:bg-stone-50/80 {{ $isSelected ? 'bg-amber-50/40 border-l-4 border-l-amber-600' : '' }}"
            >
                <div class="flex items-start justify-between gap-3">
                    <!-- Clickable Thread Info -->
                    <button
                        type="button"
                        wire:click="selectConversation({{ $conversation->id }})"
                        class="flex-1 text-left focus:outline-none cursor-pointer"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-stone-900">
                                PSID: {{ $conversation->sender_psid }}
                            </span>

                            @if($conversation->platform === 'instagram')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide bg-pink-50 text-pink-700 ring-1 ring-pink-600/20">
                                    Instagram DM
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide bg-blue-50 text-blue-700 ring-1 ring-blue-600/20">
                                    Messenger
                                </span>
                            @endif

                            @if($conversation->is_paused_for_human)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-100 text-amber-900">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                    Human Takeover
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    AI Responding
                                </span>
                            @endif
                        </div>

                        <p class="mt-1.5 text-xs text-stone-600 line-clamp-2">
                            @if($lastMessage)
                                <span class="font-semibold text-stone-800">{{ $lastMessage->role === 'model' ? 'AI:' : 'Client:' }}</span>
                                {{ $lastMessage->content }}
                            @else
                                <span class="italic text-stone-400">No messages recorded yet.</span>
                            @endif
                        </p>

                        <div class="mt-2 flex items-center gap-3 text-[11px] text-stone-400">
                            <span>Updated {{ $conversation->updated_at?->diffForHumans() }}</span>
                            <span>&bull;</span>
                            <span>{{ $conversation->messages_count }} {{ Str::plural('message', $conversation->messages_count) }}</span>
                        </div>
                    </button>

                    <!-- Per-Customer Pause AI / Human Takeover Switch -->
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <label class="text-[10px] font-semibold uppercase tracking-wider {{ $conversation->is_paused_for_human ? 'text-amber-700' : 'text-stone-400' }}">
                            Pause AI / Human Takeover
                        </label>
                        <button
                            type="button"
                            wire:click="toggleHumanTakeover({{ $conversation->id }})"
                            role="switch"
                            aria-checked="{{ $conversation->is_paused_for_human ? 'true' : 'false' }}"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-amber-600 focus:ring-offset-1 {{ $conversation->is_paused_for_human ? 'bg-amber-600' : 'bg-stone-200' }}"
                        >
                            <span class="sr-only">Pause AI / Human Takeover</span>
                            <span
                                aria-hidden="true"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $conversation->is_paused_for_human ? 'translate-x-5' : 'translate-x-0' }}"
                            ></span>
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center">
                <p class="text-sm font-medium text-stone-700">No customer conversations found</p>
                <p class="text-xs text-stone-500 mt-1">
                    Incoming Meta webhook messages at <code class="font-mono text-stone-700">POST /api/webhook/meta</code> will appear here automatically.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Selected Conversation Transcript Drawer -->
    @if($selectedConversation)
        <div class="border-t border-stone-200 bg-stone-50/70 p-5 flex-1 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-stone-700">
                            Thread History &mdash; <span class="font-mono text-stone-900">{{ $selectedConversation->sender_psid }}</span>
                        </h4>
                        <p class="text-[11px] text-stone-500">
                            Showing context history sent to Gemini (`last 10 messages`).
                        </p>
                    </div>
                    @if($selectedConversation->is_paused_for_human)
                        <span class="text-[11px] font-semibold text-amber-800 bg-amber-100 border border-amber-200 px-2.5 py-1 rounded-lg">
                            AI Paused &mdash; Human Agent Active
                        </span>
                    @endif
                </div>

                <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    @foreach($selectedConversation->messages as $msg)
                        <div class="flex {{ $msg->role === 'model' ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed shadow-2xs {{ $msg->role === 'model' ? 'bg-stone-900 text-stone-100 rounded-br-xs' : 'bg-white border border-stone-200 text-stone-800 rounded-bl-xs' }}">
                                <div class="flex items-center justify-between gap-4 mb-1 text-[10px] {{ $msg->role === 'model' ? 'text-amber-400' : 'text-stone-400' }}">
                                    <span class="font-semibold uppercase">{{ $msg->role === 'model' ? 'áscents AI (' . $msg->role . ')' : 'Customer (' . $msg->role . ')' }}</span>
                                    <span>{{ $msg->created_at?->format('M d, h:i A') }}</span>
                                </div>
                                <div class="whitespace-pre-line">{{ $msg->content }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>

