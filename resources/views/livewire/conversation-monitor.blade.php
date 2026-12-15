<section
    wire:poll.5s.visible
    x-data="window.ascentsThreadViewer(@js(csrf_token()))"
    @threads-list-updated.window="refreshIfListChanged()"
    @conversation-takeover-updated.window="handleTakeoverUpdated($event.detail)"
    @keydown.escape.window="if (activeId !== null && !$wire.showTakeoverConfirmModal) closeModal()"
    aria-labelledby="threads-heading"
    class="space-y-4"
>
    <!-- Persistent Full-Width Header, Search & Filters Bar (stays full-width when a thread is open) -->
    <div class="bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden">
        <!-- Top Toolbar -->
        <div class="px-4 sm:px-6 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="threads-heading" class="font-display text-xl font-semibold text-on-surface tracking-tight">
                    Active Customer Threads
                </h2>
                <span
                    class="inline-flex items-center gap-1.5"
                    title="Auto-refreshes every 5 seconds while this tab is active"
                >
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-live animate-pulse motion-reduce:animate-none" aria-hidden="true"></span>
                    <span class="text-xs font-semibold text-on-live-container">Live</span>
                </span>
                <span
                    role="status"
                    class="inline-flex items-center px-3 py-1 rounded-full bg-surface-container border border-outline-variant font-mono text-xs font-medium text-on-surface-variant tabular-nums"
                >
                    {{ $conversations->total() }} {{ Str::plural('Thread', $conversations->total()) }}
                </span>
            </div>

            <button
                type="button"
                wire:click="syncFromMetaInbox"
                wire:loading.attr="disabled"
                wire:target="syncFromMetaInbox"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-xl bg-surface-card border border-outline-variant text-sm font-medium text-on-surface hover:bg-surface-container disabled:opacity-60 transition cursor-pointer shrink-0"
            >
                <svg aria-hidden="true" wire:loading.remove wire:target="syncFromMetaInbox" class="w-4 h-4 text-primary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <progress wire:loading wire:target="syncFromMetaInbox" aria-label="Syncing Meta Business Suite inbox" class="loading-spinner text-primary"></progress>
                <span wire:loading.remove wire:target="syncFromMetaInbox">Sync Meta Inbox</span>
                <span wire:loading wire:target="syncFromMetaInbox">Syncing...</span>
            </button>
        </div>

        @if($inboxSyncNotice)
            <div role="status" aria-live="polite" class="mx-4 sm:mx-6 mt-3 flex items-center justify-between gap-2 rounded-xl bg-amber-container/70 border border-amber-accent/25 px-4 py-2.5 text-xs font-medium text-on-amber-container">
                <span>{{ $inboxSyncNotice }}</span>
                <button
                    type="button"
                    wire:click="$set('inboxSyncNotice', null)"
                    aria-label="Dismiss sync notice"
                    class="text-on-amber-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer"
                >
                    &times;
                </button>
            </div>
        @endif

        <!-- Search & Segmented Filters (always full-width horizontal on desktop) -->
        <search class="px-4 sm:px-6 py-3 bg-surface flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="w-full lg:max-w-md flex items-center gap-2 min-w-0">
                <label for="client-search" class="visually-hidden">Search conversations by client name, username, or PSID</label>
                <div class="relative flex items-center flex-1 min-w-0 min-h-[44px] bg-surface-card border border-outline-variant rounded-xl focus-within:border-primary focus-within:ring-1 focus-within:ring-primary transition">
                    <svg aria-hidden="true" class="w-4 h-4 text-on-surface-variant ml-3 shrink-0 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                    </svg>
                    <input
                        id="client-search"
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        wire:keydown.enter="searchMetaInbox"
                        enterkeyhint="search"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        placeholder="Search by client name, @username, or PSID..."
                        class="w-full min-h-[44px] bg-transparent border-0 pl-2.5 pr-3 text-base sm:text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none"
                    />
                </div>
                @if(trim($search) !== '')
                    <button
                        type="button"
                        wire:click="searchMetaInbox"
                        wire:loading.attr="disabled"
                        wire:target="searchMetaInbox"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-xl bg-amber-container hover:bg-amber-container/80 disabled:opacity-60 text-xs font-semibold text-on-amber-container transition cursor-pointer shrink-0"
                    >
                        <progress wire:loading wire:target="searchMetaInbox" aria-label="Searching Meta Inbox" class="loading-spinner text-on-amber-container"></progress>
                        <span wire:loading.remove wire:target="searchMetaInbox">Search</span>
                        <span wire:loading wire:target="searchMetaInbox">Searching...</span>
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div role="group" aria-label="Filter platform" class="inline-flex items-center p-1 rounded-xl bg-surface-container border border-outline-variant gap-1">
                    <button
                        type="button"
                        aria-pressed="{{ $filterPlatform === 'all' ? 'true' : 'false' }}"
                        wire:click="$set('filterPlatform', 'all')"
                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $filterPlatform === 'all' ? 'bg-surface-card text-on-surface shadow-2xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        All
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterPlatform === 'messenger' ? 'true' : 'false' }}"
                        wire:click="$set('filterPlatform', 'messenger')"
                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $filterPlatform === 'messenger' ? 'bg-surface-card text-on-messenger-container shadow-2xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        Messenger
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterPlatform === 'instagram' ? 'true' : 'false' }}"
                        wire:click="$set('filterPlatform', 'instagram')"
                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $filterPlatform === 'instagram' ? 'bg-surface-card text-on-instagram-container shadow-2xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        Instagram
                    </button>
                </div>

                <div role="group" aria-label="Filter thread status" class="inline-flex items-center p-1 rounded-xl bg-surface-container border border-outline-variant gap-1">
                    <button
                        type="button"
                        aria-pressed="{{ $filterStatus === 'all' ? 'true' : 'false' }}"
                        wire:click="$set('filterStatus', 'all')"
                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $filterStatus === 'all' ? 'bg-surface-card text-on-surface shadow-2xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        All
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterStatus === 'active' ? 'true' : 'false' }}"
                        wire:click="$set('filterStatus', 'active')"
                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $filterStatus === 'active' ? 'bg-surface-card text-on-live-container shadow-2xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        AI Active
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterStatus === 'paused' ? 'true' : 'false' }}"
                        wire:click="$set('filterStatus', 'paused')"
                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer {{ $filterStatus === 'paused' ? 'bg-surface-card text-on-amber-container shadow-2xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        Human Takeover
                    </button>
                </div>
            </div>
        </search>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left / Full-Width Thread List Card -->
        <div
            :class="activeId !== null ? 'hidden lg:flex lg:col-span-5' : 'flex lg:col-span-12'"
            class="bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex-col"
        >
            <!-- Compact Threads Header (shown in split-pane mode) -->
            <div
                x-show="activeId !== null"
                style="display: none;"
                class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-2 bg-surface-card"
            >
                <div class="flex items-center gap-2">
                    <span class="font-display text-lg font-semibold text-on-surface">Threads</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-container border border-outline-variant font-mono text-xs text-on-surface-variant tabular-nums">
                        {{ $conversations->total() }}
                    </span>
                </div>
                <span class="text-xs text-on-surface-variant tabular-nums">
                    Page {{ $conversations->currentPage() }} of {{ $conversations->lastPage() }}
                </span>
            </div>

            <!-- Thread List -->
            <div class="divide-y divide-outline-variant max-h-[680px] overflow-y-auto custom-scroller" role="list" aria-label="Customer threads">
                @forelse($conversations as $conversation)
                    @php
                        $lastMessage = $conversation->latestMessage;
                        $displayName = $conversation->display_name;
                        $initials = collect(explode(' ', trim(ltrim($displayName, '@'))))
                            ->filter()
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->take(2)
                            ->implode('');
                        $updatedTs = $conversation->updated_at?->timestamp ?? 0;
                        $lastSystemEvent = $lastMessage
                            ? \App\Models\Message::detectSystemEvent($lastMessage->content, $lastMessage->attachments)
                            : null;
                    @endphp
                    <article
                        role="listitem"
                        wire:key="conv-{{ $conversation->id }}"
                        id="conv-row-{{ $conversation->id }}"
                        data-count="{{ $conversation->messages_count }}"
                        data-updated="{{ $updatedTs }}"
                        :class="[
                            activeId === {{ $conversation->id }} ? 'bg-surface-container border-l-2 border-l-primary' : 'hover:bg-surface',
                            activeId !== null ? 'p-4' : 'px-4 sm:px-6 py-4'
                        ]"
                        class="transition"
                    >
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <!-- Clickable Client & Message Area (0ms Instant Open + 150ms Hover Prefetch) -->
                            <button
                                type="button"
                                @mouseenter="schedulePrefetch({{ $conversation->id }}, {{ $conversation->messages_count }}, {{ $updatedTs }})"
                                @mouseleave="cancelPrefetch()"
                                @click="openThread({
                                    id: {{ $conversation->id }},
                                    display_name: @js($displayName),
                                    initials: @js($initials ?: 'C'),
                                    client_username: @js($conversation->client_username ? '@'.ltrim($conversation->client_username, '@') : null),
                                    platform: @js($conversation->platform ?: 'messenger'),
                                    sender_psid: @js($conversation->sender_psid),
                                    is_paused_for_human: @js((bool) $conversation->is_paused_for_human),
                                    messages_count: {{ $conversation->messages_count }},
                                    last_activity: @js($conversation->updated_at?->timezone('Asia/Manila')->format('M d, Y h:i A').' PHT'),
                                    updated_at_ts: {{ $updatedTs }}
                                })"
                                class="flex-1 text-left flex items-start gap-3 min-w-0 cursor-pointer group"
                            >
                                <div
                                    :class="activeId !== null ? 'w-10 h-10 text-xs' : 'w-11 h-11 text-sm'"
                                    class="rounded-full bg-espresso text-on-espresso flex items-center justify-center font-display font-semibold tracking-wide shrink-0 mt-0.5"
                                    aria-hidden="true"
                                >
                                    {{ $initials ?: 'C' }}
                                </div>

                                <div class="min-w-0 flex-1 flex flex-col gap-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[15px] font-semibold text-on-surface group-hover:text-primary transition">
                                            {{ $displayName }}
                                        </span>

                                        @if($conversation->client_username)
                                            <span x-show="activeId === null" class="font-mono text-xs text-on-surface-variant">
                                                {{ '@' . ltrim($conversation->client_username, '@') }}
                                            </span>
                                        @endif

                                        @if($conversation->platform === 'instagram')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-instagram-container text-on-instagram-container">
                                                Instagram DM
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-messenger-container text-on-messenger-container">
                                                Messenger
                                            </span>
                                        @endif

                                        @if($conversation->is_paused_for_human)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-container text-on-amber-container">
                                                <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-amber-accent"></span>
                                                Human Takeover
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-live-container text-on-live-container">
                                                <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-emerald-live"></span>
                                                AI Responding
                                            </span>
                                        @endif
                                    </div>

                                    <p
                                        :class="activeId !== null ? 'text-xs line-clamp-2' : 'text-sm line-clamp-2 max-w-prose'"
                                        class="text-on-surface-variant"
                                    >
                                        @if($lastMessage)
                                            @if($lastSystemEvent)
                                                <span class="font-semibold text-on-surface">Update:</span>
                                                {{ $lastSystemEvent['label'] }}
                                            @else
                                                <span class="font-semibold text-on-surface">{{ $lastMessage->role === 'model' ? 'AI:' : $displayName.':' }}</span>
                                                @if(trim((string) $lastMessage->content) !== '')
                                                    {{ $lastMessage->content }}
                                                @elseif(! empty($lastMessage->attachments))
                                                    Sent {{ count($lastMessage->attachments) }} {{ Str::plural('photo', count($lastMessage->attachments)) }}
                                                @endif
                                            @endif
                                        @else
                                            <span class="italic text-outline">No messages recorded yet.</span>
                                        @endif
                                    </p>

                                    <div class="flex flex-wrap items-center gap-2 text-xs text-on-surface-variant tabular-nums">
                                        <span>Updated {{ $conversation->updated_at?->diffForHumans() }}</span>
                                        <span aria-hidden="true">&bull;</span>
                                        <span>{{ $conversation->messages_count }} {{ Str::plural('message', $conversation->messages_count) }}</span>
                                        <span x-show="activeId === null" aria-hidden="true">&bull;</span>
                                        <span x-show="activeId === null" class="font-semibold text-primary group-hover:text-primary-hover group-hover:underline underline-offset-4">
                                            View thread &amp; details
                                        </span>
                                    </div>
                                </div>
                            </button>

                            <!-- Right-Aligned Human Takeover Switch (shown in full-width list; in split-pane available inside Details tab) -->
                            <div
                                x-show="activeId === null"
                                class="flex items-center justify-between md:justify-end gap-3 pt-2 md:pt-0 border-t md:border-t-0 border-outline-variant shrink-0"
                            >
                                <label
                                    for="takeover-{{ $conversation->id }}"
                                    class="inline-flex items-center gap-3 min-h-[44px] cursor-pointer"
                                >
                                    <span class="text-[11px] font-semibold uppercase tracking-wider {{ $conversation->is_paused_for_human ? 'text-primary' : 'text-on-surface-variant' }}">
                                        Human Takeover
                                    </span>
                                    <input
                                        wire:key="takeover-switch-{{ $conversation->id }}-{{ $conversation->is_paused_for_human ? 'on' : 'off' }}"
                                        id="takeover-{{ $conversation->id }}"
                                        type="checkbox"
                                        switch
                                        @checked($conversation->is_paused_for_human)
                                        @click.prevent="$wire.requestTakeoverConfirmation({{ $conversation->id }})"
                                        class="w-11 h-6"
                                    />
                                </label>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="px-6 py-12 text-center flex flex-col items-center gap-2">
                        <svg aria-hidden="true" class="w-8 h-8 text-outline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z" />
                        </svg>
                        <p class="text-[15px] font-semibold text-on-surface">No matching customer threads found</p>
                        <p class="text-xs text-on-surface-variant max-w-md">
                            @if(trim($search) !== '')
                                Click <strong>Search</strong> (or press Enter) to search across Meta Business Suite, or click <strong>Next</strong> below to scan older threads.
                            @else
                                Click <strong>Sync Meta Inbox</strong> to load the latest 10 threads, or wait for incoming Meta webhook messages.
                            @endif
                        </p>
                    </div>
                @endforelse
            </div>

            @php
                $hasRemoteNextBrowse = trim($search) === '' && $metaNextPageUrl;
                $hasRemoteNextSearch = trim($search) !== '' && $metaSearchNextUrl;
            @endphp
            @if($conversations->hasPages() || $hasRemoteNextBrowse || $hasRemoteNextSearch)
                <nav aria-label="Customer threads pagination" class="px-4 sm:px-6 py-3 bg-surface border-t border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-on-surface-variant tabular-nums">
                        Showing <strong class="font-semibold text-on-surface">{{ $conversations->firstItem() ?? 0 }}–{{ $conversations->lastItem() ?? 0 }}</strong>
                        of <strong class="font-semibold text-on-surface">{{ $conversations->total() }}</strong> threads
                    </p>

                    <div class="inline-flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="previousPage"
                            @disabled($conversations->onFirstPage())
                            class="inline-flex items-center justify-center gap-1 min-h-[44px] px-4 py-2 rounded-xl bg-surface-card border border-outline-variant text-sm font-medium text-on-surface hover:bg-surface-container disabled:opacity-45 disabled:cursor-not-allowed transition cursor-pointer"
                        >
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                            </svg>
                            <span>Previous</span>
                        </button>
                        <span class="px-1.5 font-mono text-xs text-on-surface-variant tabular-nums">
                            {{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}
                        </span>
                        <button
                            type="button"
                            wire:click="goToNextPage"
                            wire:loading.attr="disabled"
                            wire:target="goToNextPage"
                            @disabled(! $conversations->hasMorePages() && ! $hasRemoteNextBrowse && ! $hasRemoteNextSearch)
                            class="inline-flex items-center justify-center gap-1 min-h-[44px] px-4 py-2 rounded-xl bg-surface-card border border-outline-variant text-sm font-medium text-on-surface hover:bg-surface-container disabled:opacity-45 disabled:cursor-not-allowed transition cursor-pointer"
                        >
                            <progress wire:loading wire:target="goToNextPage" aria-label="Loading next threads" class="loading-spinner text-primary"></progress>
                            <span wire:loading.remove wire:target="goToNextPage">Next</span>
                            <span wire:loading wire:target="goToNextPage">Loading...</span>
                            <svg aria-hidden="true" wire:loading.remove wire:target="goToNextPage" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                            </svg>
                        </button>
                    </div>
                </nav>
            @endif
        </div>

        <!-- Right-Hand Split Pane (Desktop) / Full-Width Drill-Down (Mobile): Instant Alpine-Cached Thread Viewer -->
        <div
            wire:ignore
            x-ref="threadPanel"
            x-show="activeId !== null && conversation !== null"
            style="display: none;"
            aria-label="Customer thread viewer"
            class="lg:col-span-7 bg-surface-card border border-outline-variant rounded-2xl shadow-xs overflow-hidden flex flex-col lg:sticky lg:top-20"
        >
            <!-- Viewer Header -->
            <div class="px-4 sm:px-6 pt-5 border-b border-outline-variant flex flex-col gap-3 bg-surface-card shrink-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div
                            class="w-12 h-12 rounded-full bg-espresso text-on-espresso flex items-center justify-center font-display font-semibold text-[15px] tracking-wide shrink-0"
                            aria-hidden="true"
                            x-text="conversation?.initials || 'C'"
                        ></div>

                        <div class="min-w-0 flex flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-display text-xl font-semibold text-on-surface truncate" x-text="conversation?.display_name || ''"></h3>
                                <span
                                    :class="conversation?.platform === 'instagram' ? 'bg-instagram-container text-on-instagram-container' : 'bg-messenger-container text-on-messenger-container'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    x-text="conversation?.platform === 'instagram' ? 'Instagram DM' : 'Messenger'"
                                ></span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span
                                    :class="conversation?.is_paused_for_human ? 'bg-amber-accent' : 'bg-emerald-live'"
                                    class="w-2 h-2 rounded-full shrink-0"
                                    aria-hidden="true"
                                ></span>
                                <span
                                    :class="conversation?.is_paused_for_human ? 'text-on-amber-container' : 'text-on-live-container'"
                                    class="text-xs font-medium"
                                    x-text="conversation?.is_paused_for_human ? 'Human Takeover • Automated AI replies paused' : 'AI Responding • Auto-responder active for this thread'"
                                ></span>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closeModal()"
                        aria-label="Close thread viewer"
                        class="inline-flex items-center justify-center gap-1.5 min-w-[44px] min-h-[44px] px-2.5 rounded-xl bg-surface-card border border-outline-variant text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition cursor-pointer shrink-0"
                    >
                        <span class="lg:hidden text-xs font-semibold">Back</span>
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Sub-Tabs: Thread (N) and Details -->
                <div
                    focusgroup="tablist nomemory"
                    role="tablist"
                    aria-label="Conversation views"
                    style="--tab-accent: #b45309;"
                    class="flex items-center gap-6 -mb-px"
                >
                    <button
                        type="button"
                        role="tab"
                        id="modal-tab-thread"
                        :aria-selected="tab === 'thread' ? 'true' : 'false'"
                        @click="tab = 'thread'; scrollToBottom()"
                        :class="tab === 'thread' ? 'text-on-surface' : 'text-on-surface-variant hover:text-on-surface'"
                        class="flex-none min-h-[44px] px-1 text-sm font-medium transition cursor-pointer inline-flex items-center gap-1.5 tabular-nums"
                    >
                        <span>Thread</span>
                        <span class="font-mono text-xs text-on-surface-variant" x-text="'(' + (conversation?.messages_count ?? 0) + ')'"></span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="modal-tab-details"
                        :aria-selected="tab === 'details' ? 'true' : 'false'"
                        @click="tab = 'details'"
                        :class="tab === 'details' ? 'text-on-surface' : 'text-on-surface-variant hover:text-on-surface'"
                        class="flex-none min-h-[44px] px-1 text-sm font-medium transition cursor-pointer inline-flex items-center"
                    >
                        <span>Details</span>
                    </button>
                </div>
            </div>

            <!-- Tab 1: Scrollable Read-Only Thread Messages -->
            <div
                x-ref="messageScroller"
                role="tabpanel"
                aria-labelledby="modal-tab-thread"
                x-show="tab === 'thread'"
                tabindex="0"
                @scroll.passive="maybeLoadOlder()"
                class="bg-surface px-4 sm:px-6 py-5 flex-1 min-h-[380px] max-h-[65vh] overflow-y-auto custom-scroller focus:outline-none"
            >
                <div class="flex flex-col gap-4">
                    <!-- First-load spinner only when thread wasn't cached/prefetched yet -->
                    <div x-show="loadingInitial" class="py-12 flex items-center justify-center gap-2.5 text-sm font-medium text-on-surface-variant">
                        <progress aria-label="Loading messages" class="loading-spinner text-primary"></progress>
                        <span>Loading messages...</span>
                    </div>

                    <!-- Top Pill Button: Load Older Messages -->
                    <div x-show="!loadingInitial && hasMore" class="flex justify-center">
                        <button
                            type="button"
                            @click="loadOlder()"
                            :disabled="loadingOlder"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-1.5 rounded-full bg-surface-card border border-outline-variant text-xs font-semibold text-on-surface-variant hover:text-on-surface hover:bg-surface-container disabled:opacity-60 shadow-2xs transition cursor-pointer"
                        >
                            <progress x-show="loadingOlder" aria-label="Loading older messages" class="loading-spinner text-primary"></progress>
                            <svg x-show="!loadingOlder" aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                            </svg>
                            <span x-show="!loadingOlder">Scroll up or click to load older messages</span>
                            <span x-show="loadingOlder">Loading older messages...</span>
                        </button>
                    </div>

                    <p
                        x-show="!loadingInitial && !hasMore && messages.length > 0"
                        class="font-mono text-xs text-on-surface-variant text-center"
                    >
                        Beginning of conversation
                    </p>

                    <template x-for="msg in messages" :key="msg.id">
                        <div>
                            <!-- Centered Meta Business Suite-Style System Update Pill -->
                            <template x-if="msg.system_event">
                                <div class="flex flex-col items-center gap-1 py-1">
                                    <div class="inline-flex items-center justify-center gap-2 max-w-[90%] rounded-full bg-surface-container border border-outline-variant px-4 py-1.5 text-xs font-semibold text-on-surface text-center">
                                        <template x-if="msg.system_event.kind === 'lead_stage'">
                                            <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="10" cy="10" r="6.5" />
                                                <circle cx="10" cy="10" r="2.25" />
                                                <path stroke-linecap="round" d="M10 1.75v2M10 16.25v2M1.75 10h2M16.25 10h2" />
                                            </svg>
                                        </template>
                                        <template x-if="msg.system_event.kind === 'call'">
                                            <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.75 4.75A2 2 0 0 1 4.75 2.75h2.1a1 1 0 0 1 .96.73l.74 2.6a1 1 0 0 1-.27.98l-1.15 1.15a11.05 11.05 0 0 0 4.66 4.66l1.15-1.15a1 1 0 0 1 .98-.27l2.6.74a1 1 0 0 1 .73.96v2.1a2 2 0 0 1-2 2h-.75C7.92 17.25 2.75 12.08 2.75 5.5v-.75Z" />
                                            </svg>
                                        </template>
                                        <template x-if="msg.system_event.kind === 'activity'">
                                            <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <circle cx="10" cy="10" r="7.25" />
                                                <path stroke-linecap="round" d="M10 9.25v4M10 6.5h.01" />
                                            </svg>
                                        </template>
                                        <span x-text="msg.system_event.label"></span>
                                    </div>
                                    <span class="font-mono text-xs text-on-surface-variant tabular-nums" x-text="msg.time"></span>
                                </div>
                            </template>

                            <!-- Left-Aligned White Client Chat Bubble -->
                            <template x-if="!msg.system_event && msg.role === 'user'">
                                <div class="flex flex-col items-start gap-1.5 max-w-[85%]">
                                    <template x-if="msg.content !== ''">
                                        <div class="bg-surface-card border border-outline-variant rounded-2xl px-4 py-3 shadow-2xs">
                                            <p class="text-xs font-semibold text-on-surface mb-1" x-text="conversation?.display_name || 'Client'"></p>
                                            <div class="text-sm leading-relaxed text-on-surface whitespace-pre-line text-pretty" x-text="msg.content"></div>
                                        </div>
                                    </template>
                                    <template x-if="msg.attachments && msg.attachments.length > 0">
                                        <div
                                            :class="msg.attachments.length === 1 ? 'grid-cols-1' : (msg.attachments.length === 2 ? 'grid-cols-2' : 'grid-cols-3')"
                                            class="rounded-2xl border border-outline-variant bg-surface-card p-2 shadow-2xs grid gap-2"
                                        >
                                            <template x-for="(att, idx) in msg.attachments" :key="idx">
                                                <a :href="att.url" target="_blank" rel="noopener" class="group block rounded-lg overflow-hidden border border-outline-variant bg-surface-container">
                                                    <img
                                                        :src="att.url"
                                                        :alt="att.name || 'Customer attachment'"
                                                        loading="lazy"
                                                        @load="pinBottomIfNearEnd()"
                                                        :class="msg.attachments.length === 1 ? 'max-h-60' : 'h-28'"
                                                        class="w-full object-cover group-hover:scale-[1.02] motion-reduce:transform-none transition duration-200"
                                                    />
                                                    <span class="visually-hidden" x-text="(att.name || 'Customer attachment') + ' (opens in new tab)'"></span>
                                                </a>
                                            </template>
                                        </div>
                                    </template>
                                    <span class="font-mono text-xs text-on-surface-variant px-1 tabular-nums" x-text="msg.time"></span>
                                </div>
                            </template>

                            <!-- Right-Aligned Deep Espresso AI / Page Bubble -->
                            <template x-if="!msg.system_event && msg.role !== 'user'">
                                <div class="flex flex-col items-end gap-1.5">
                                    <div class="max-w-[90%] sm:max-w-[85%] space-y-2">
                                        <template x-for="(seg, sIdx) in msg.segments" :key="sIdx">
                                            <div>
                                                <template x-if="seg.type === 'text'">
                                                    <div class="bg-espresso text-white rounded-2xl px-4 py-3 shadow-2xs">
                                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-on-espresso mb-1">áscents AI</p>
                                                        <div class="text-sm leading-relaxed text-white whitespace-pre-line text-pretty" x-text="seg.content"></div>
                                                    </div>
                                                </template>
                                                <template x-if="seg.type === 'badge'">
                                                    <div class="flex justify-end">
                                                        <div
                                                            :class="seg.tone === 'emerald' ? 'text-emerald-300' : 'text-on-espresso'"
                                                            class="rounded-xl px-3 py-2 text-xs bg-espresso border border-stone-800"
                                                            x-text="'📎 ' + seg.label"
                                                        ></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="msg.attachments && msg.attachments.length > 0">
                                            <div class="flex justify-end">
                                                <div
                                                    :class="msg.attachments.length === 1 ? 'grid-cols-1' : (msg.attachments.length === 2 ? 'grid-cols-2' : 'grid-cols-3')"
                                                    class="rounded-2xl bg-espresso p-2.5 shadow-2xs grid gap-2"
                                                >
                                                    <template x-for="(att, idx) in msg.attachments" :key="idx">
                                                        <a :href="att.url" target="_blank" rel="noopener" class="group block rounded-lg overflow-hidden bg-surface-container">
                                                            <img
                                                                :src="att.url"
                                                                :alt="att.name || 'Sent image attachment'"
                                                                loading="lazy"
                                                                @load="pinBottomIfNearEnd()"
                                                                :class="msg.attachments.length === 1 ? 'max-h-60' : 'h-28'"
                                                                class="w-full object-cover group-hover:scale-[1.02] motion-reduce:transform-none transition duration-200"
                                                            />
                                                            <span class="visually-hidden" x-text="(att.name || 'Sent image attachment') + ' (opens in new tab)'"></span>
                                                        </a>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <span class="font-mono text-xs text-on-surface-variant px-1 tabular-nums" x-text="msg.time"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <p
                        x-show="!loadingInitial && messages.length === 0"
                        class="text-sm text-on-surface-variant text-center py-10"
                    >
                        No messages recorded in this conversation yet.
                    </p>
                </div>
            </div>

            <!-- Tab 2: Client & Conversation Details -->
            <div
                role="tabpanel"
                aria-labelledby="modal-tab-details"
                x-show="tab === 'details'"
                tabindex="0"
                class="bg-surface px-4 sm:px-6 py-6 flex-1 min-h-[380px] max-h-[65vh] overflow-y-auto custom-scroller focus:outline-none"
            >
                <div class="space-y-5">
                    <div
                        x-show="profileNotice"
                        role="status"
                        class="rounded-xl bg-amber-container/80 border border-amber-accent/25 px-4 py-2.5 text-xs font-medium text-on-amber-container"
                        x-text="profileNotice"
                    ></div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-surface-card border border-outline-variant rounded-xl p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Client Name</dt>
                            <dd class="mt-1 text-[15px] font-semibold text-on-surface" x-text="conversation?.display_name || ''"></dd>
                        </div>

                        <div class="bg-surface-card border border-outline-variant rounded-xl p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Username</dt>
                            <dd class="mt-1 font-mono text-xs text-on-surface" x-text="conversation?.client_username || 'Not available'"></dd>
                        </div>

                        <div class="bg-surface-card border border-outline-variant rounded-xl p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Platform</dt>
                            <dd class="mt-1 text-sm font-medium text-on-surface" x-text="conversation?.platform === 'instagram' ? 'Instagram Direct Messages' : 'Facebook Messenger'"></dd>
                        </div>

                        <div class="bg-surface-card border border-outline-variant rounded-xl p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Meta Sender PSID</dt>
                            <dd class="mt-1 font-mono text-xs text-on-surface break-all tabular-nums" x-text="conversation?.sender_psid || ''"></dd>
                        </div>

                        <div class="bg-surface-card border border-outline-variant rounded-xl p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Messages Logged</dt>
                            <dd class="mt-1 text-sm font-semibold text-on-surface tabular-nums" x-text="(conversation?.messages_count ?? 0) + ((conversation?.messages_count ?? 0) === 1 ? ' message' : ' messages')"></dd>
                        </div>

                        <div class="bg-surface-card border border-outline-variant rounded-xl p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Last Activity</dt>
                            <dd class="mt-1 font-mono text-xs text-on-surface tabular-nums" x-text="conversation?.last_activity || ''"></dd>
                        </div>
                    </dl>

                    <div class="bg-surface-card border border-outline-variant rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-on-surface">Human Takeover Mode</p>
                            <p class="text-xs text-on-surface-variant mt-0.5">
                                Switch to manual replies for this client when coordinating directly in Meta Business Suite.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="$wire.requestTakeoverConfirmation(activeId)"
                            :class="conversation?.is_paused_for_human ? 'border-amber-accent/30 bg-amber-container text-on-amber-container hover:bg-amber-container/80' : 'border-emerald-live/25 bg-live-container text-on-live-container hover:bg-live-container/80'"
                            class="inline-flex items-center justify-center min-h-[44px] rounded-xl border px-4 py-2 text-xs font-semibold transition cursor-pointer shrink-0"
                            x-text="conversation?.is_paused_for_human ? 'Human Takeover On (Switch to AI)' : 'AI Active (Enable Human Takeover)'"
                        ></button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-outline-variant">
                        <button
                            type="button"
                            @click="syncProfile()"
                            :disabled="syncingProfile"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl border border-outline-variant bg-surface-card hover:bg-surface-container disabled:opacity-60 px-4 py-2 text-sm font-medium text-on-surface transition cursor-pointer"
                        >
                            <progress x-show="syncingProfile" aria-label="Syncing client profile" class="loading-spinner text-primary"></progress>
                            <span x-show="!syncingProfile">Sync Profile from Meta</span>
                            <span x-show="syncingProfile">Syncing...</span>
                        </button>

                        <button
                            type="button"
                            @click="closeModal()"
                            class="inline-flex items-center justify-center min-h-[44px] rounded-xl bg-espresso hover:bg-stone-800 px-5 py-2 text-sm font-medium text-white transition cursor-pointer"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>

            <!-- Quiet Read-Only Footer -->
            <footer class="px-4 sm:px-6 py-3 bg-surface-card border-t border-outline-variant flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs text-on-surface-variant">
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Read-only thread monitor &bull; Replies managed by áscents AI</span>
                </div>
                <span class="font-mono text-xs text-on-surface-variant tabular-nums" x-text="(conversation?.messages_count ?? 0) + ((conversation?.messages_count ?? 0) === 1 ? ' message' : ' messages')"></span>
            </footer>
        </div>
    </div>

    <!-- Native <dialog> Confirmation Modal for Human Takeover Toggle -->
    <dialog
        wire:ignore.self
        id="takeover-confirm-dialog"
        aria-labelledby="takeover-confirm-title"
        closedby="any"
        x-data
        x-effect="$wire.showTakeoverConfirmModal ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
        @close="if ($wire.showTakeoverConfirmModal) $wire.cancelTakeoverConfirmation()"
        class="modern-dialog w-full max-w-md p-4"
    >
        @if($pendingTakeoverConversation)
            @php
                $isCurrentlyPaused = $pendingTakeoverConversation->is_paused_for_human;
                $targetClientName = $pendingTakeoverConversation->display_name;
            @endphp
            <div class="bg-surface-card rounded-2xl border border-outline-variant shadow-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-outline-variant flex items-center justify-between {{ $isCurrentlyPaused ? 'bg-live-container/70' : 'bg-amber-container/70' }}">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="inline-flex items-center justify-center w-9 h-9 rounded-xl {{ $isCurrentlyPaused ? 'bg-live-container text-on-live-container' : 'bg-amber-container text-on-amber-container' }}">
                            @if($isCurrentlyPaused)
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                </svg>
                            @else
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            @endif
                        </span>
                        <h1 id="takeover-confirm-title" class="font-display text-base font-semibold text-on-surface">
                            {{ $isCurrentlyPaused ? 'Return Thread to AI Auto-Responder?' : 'Enable Human Takeover?' }}
                        </h1>
                    </div>
                    <button
                        type="button"
                        command="close"
                        commandfor="takeover-confirm-dialog"
                        wire:click="cancelTakeoverConfirmation"
                        aria-label="Close confirmation dialog"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container text-lg leading-none cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-sm leading-relaxed text-on-surface-variant">
                        @if($isCurrentlyPaused)
                            Disable Human Takeover for <strong class="text-on-surface">{{ $targetClientName }}</strong>? The Gemini AI concierge will resume replying automatically to new messages from this client.
                        @else
                            Turn on Human Takeover for <strong class="text-on-surface">{{ $targetClientName }}</strong>? Automated AI replies will stop for this client so you can reply manually in Meta Business Suite.
                        @endif
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-outline-variant">
                        <button
                            type="button"
                            autofocus
                            command="close"
                            commandfor="takeover-confirm-dialog"
                            wire:click="cancelTakeoverConfirmation"
                            class="min-h-[44px] rounded-xl border border-outline-variant bg-surface-card px-4 py-2 text-sm font-medium text-on-surface hover:bg-surface-container cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="confirmTakeoverToggle"
                            class="min-h-[44px] rounded-xl px-4 py-2 text-sm font-medium text-white shadow-2xs transition cursor-pointer {{ $isCurrentlyPaused ? 'bg-emerald-live hover:bg-on-live-container' : 'bg-primary hover:bg-primary-hover' }}"
                        >
                            {{ $isCurrentlyPaused ? 'Yes, Resume AI' : 'Yes, Enable Human Takeover' }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </dialog>
</section>
