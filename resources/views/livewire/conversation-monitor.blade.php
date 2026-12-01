<section wire:poll.5s.visible aria-labelledby="threads-heading" class="bg-white rounded-2xl border border-stone-200/80 shadow-sm overflow-hidden flex flex-col">
    <!-- Header & Search Filters -->
    <div class="px-6 py-4 border-b border-stone-100 bg-stone-50/50 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 id="threads-heading" class="text-sm font-semibold text-stone-900 uppercase tracking-wider">
                    Active Customer Threads
                </h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Click any customer message to open the thread and details modal. Toggle Human Takeover to apply/remove your Meta label.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700" title="Auto-refreshes every 5 seconds while this tab is active">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse motion-reduce:animate-none"></span>
                    Live
                </span>
                <button
                    type="button"
                    wire:click="syncFromMetaInbox"
                    wire:loading.attr="disabled"
                    wire:target="syncFromMetaInbox"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 disabled:opacity-60 px-3 py-1.5 text-xs font-semibold text-stone-700 transition cursor-pointer"
                >
                    <svg aria-hidden="true" wire:loading.remove wire:target="syncFromMetaInbox" class="w-3.5 h-3.5 text-stone-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <progress wire:loading wire:target="syncFromMetaInbox" aria-label="Syncing Meta Business Suite inbox" class="loading-spinner text-stone-600"></progress>
                    <span wire:loading.remove wire:target="syncFromMetaInbox">Sync Meta Inbox</span>
                    <span wire:loading wire:target="syncFromMetaInbox">Syncing...</span>
                </button>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-700">
                    {{ $conversations->total() }} {{ Str::plural('Thread', $conversations->total()) }}
                </span>
            </div>
        </div>

        @if($inboxSyncNotice)
            <div role="status" aria-live="polite" class="flex items-center justify-between gap-2 rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2 text-xs font-medium text-amber-900">
                <span>{{ $inboxSyncNotice }}</span>
                <button
                    type="button"
                    wire:click="$set('inboxSyncNotice', null)"
                    aria-label="Dismiss sync notice"
                    class="text-amber-700 hover:text-amber-900 px-1 cursor-pointer"
                >
                    &times;
                </button>
            </div>
        @endif

        <search class="flex flex-col lg:flex-row gap-2">
            <div class="flex flex-1 gap-2 min-w-0">
                <label for="client-search" class="visually-hidden">Search conversations by client name or username</label>
                <input
                    id="client-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    wire:keydown.enter="searchMetaInbox"
                    enterkeyhint="search"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Search by client name or username..."
                    class="flex-1 min-w-0 rounded-xl border border-stone-300 bg-white px-3.5 py-1.5 text-base sm:text-xs text-stone-800 placeholder-stone-400 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                />
                @if(trim($search) !== '')
                    <button
                        type="button"
                        wire:click="searchMetaInbox"
                        wire:loading.attr="disabled"
                        wire:target="searchMetaInbox"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 disabled:opacity-60 px-3.5 py-1.5 text-xs font-semibold text-amber-900 transition cursor-pointer shrink-0"
                    >
                        <progress wire:loading wire:target="searchMetaInbox" aria-label="Searching Meta Inbox" class="loading-spinner text-amber-700"></progress>
                        <span wire:loading.remove wire:target="searchMetaInbox">Search</span>
                        <span wire:loading wire:target="searchMetaInbox">Searching...</span>
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div role="group" aria-label="Filter platform" class="inline-flex rounded-xl bg-stone-100 p-1 text-xs">
                    <button
                        type="button"
                        aria-pressed="{{ $filterPlatform === 'all' ? 'true' : 'false' }}"
                        wire:click="$set('filterPlatform', 'all')"
                        class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterPlatform === 'all' ? 'bg-white text-stone-900 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                    >
                        All
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterPlatform === 'messenger' ? 'true' : 'false' }}"
                        wire:click="$set('filterPlatform', 'messenger')"
                        class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterPlatform === 'messenger' ? 'bg-white text-blue-700 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                    >
                        Messenger
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterPlatform === 'instagram' ? 'true' : 'false' }}"
                        wire:click="$set('filterPlatform', 'instagram')"
                        class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterPlatform === 'instagram' ? 'bg-white text-pink-700 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                    >
                        Instagram
                    </button>
                </div>

                <div role="group" aria-label="Filter thread status" class="inline-flex rounded-xl bg-stone-100 p-1 text-xs">
                    <button
                        type="button"
                        aria-pressed="{{ $filterStatus === 'all' ? 'true' : 'false' }}"
                        wire:click="$set('filterStatus', 'all')"
                        class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterStatus === 'all' ? 'bg-white text-stone-900 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                    >
                        All
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterStatus === 'active' ? 'true' : 'false' }}"
                        wire:click="$set('filterStatus', 'active')"
                        class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterStatus === 'active' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                    >
                        AI Active
                    </button>
                    <button
                        type="button"
                        aria-pressed="{{ $filterStatus === 'paused' ? 'true' : 'false' }}"
                        wire:click="$set('filterStatus', 'paused')"
                        class="px-2.5 py-1 rounded-lg font-medium transition cursor-pointer {{ $filterStatus === 'paused' ? 'bg-white text-amber-700 shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                    >
                        Human Takeover
                    </button>
                </div>
            </div>
        </search>
    </div>

    <!-- Thread List -->
    <div class="divide-y divide-stone-100 max-h-[540px] overflow-y-auto custom-scroller">
        @forelse($conversations as $conversation)
            @php
                $isSelected = $showThreadModal && $selectedConversation && $selectedConversation->id === $conversation->id;
                $lastMessage = $conversation->latestMessage;
                $displayName = $conversation->display_name;
                $initials = collect(explode(' ', trim(ltrim($displayName, '@'))))
                    ->filter()
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->take(2)
                    ->implode('');
            @endphp
            <div
                wire:key="conv-{{ $conversation->id }}"
                class="p-4 transition hover:bg-stone-50/80 {{ $isSelected ? 'bg-amber-50/40 border-l-4 border-l-amber-600' : '' }}"
            >
                <div class="flex items-start justify-between gap-4">
                    <!-- Clickable Client & Message Area (Opens Modal Instantly) -->
                    <button
                        type="button"
                        x-on:click="window.dispatchEvent(new CustomEvent('open-thread-preview', { detail: { id: {{ $conversation->id }}, name: @js($displayName), initials: @js($initials ?: 'C') } }))"
                        wire:click="selectConversation({{ $conversation->id }})"
                        class="flex-1 text-left flex items-start gap-3.5 cursor-pointer group"
                    >
                        <div class="w-9 h-9 rounded-full bg-stone-900 text-amber-400 flex items-center justify-center font-semibold text-xs shrink-0 mt-0.5 ring-1 ring-stone-200" aria-hidden="true">
                            {{ $initials ?: 'C' }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-stone-900 group-hover:text-amber-800 transition">
                                    {{ $displayName }}
                                </span>

                                @if($conversation->client_username)
                                    <span class="font-mono text-[11px] text-stone-500">
                                        {{ '@' . ltrim($conversation->client_username, '@') }}
                                    </span>
                                @endif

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
                                        <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                        Human Takeover
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-700">
                                        <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        AI Responding
                                    </span>
                                @endif
                            </div>

                            <p class="mt-1.5 text-xs text-stone-600 line-clamp-2">
                                @if($lastMessage)
                                    <span class="font-semibold text-stone-800">{{ $lastMessage->role === 'model' ? 'AI:' : $displayName.':' }}</span>
                                    @if(trim((string) $lastMessage->content) !== '')
                                        {{ $lastMessage->content }}
                                    @elseif(! empty($lastMessage->attachments))
                                        Sent {{ count($lastMessage->attachments) }} {{ Str::plural('photo', count($lastMessage->attachments)) }}
                                    @endif
                                @else
                                    <span class="italic text-stone-400">No messages recorded yet.</span>
                                @endif
                            </p>

                            <div class="mt-2 flex items-center gap-3 text-[11px] text-stone-400">
                                <span>Updated {{ $conversation->updated_at?->diffForHumans() }}</span>
                                <span aria-hidden="true">&bull;</span>
                                <span>{{ $conversation->messages_count }} {{ Str::plural('message', $conversation->messages_count) }}</span>
                                <span aria-hidden="true">&bull;</span>
                                <span class="text-amber-700 font-medium group-hover:underline">View thread &amp; details</span>
                            </div>
                        </div>
                    </button>

                    <!-- Per-Customer Native HTML Switch Control -->
                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        <label
                            for="takeover-{{ $conversation->id }}"
                            class="text-[10px] font-semibold uppercase tracking-wider cursor-pointer {{ $conversation->is_paused_for_human ? 'text-amber-700' : 'text-stone-500' }}"
                        >
                            Human Takeover
                        </label>
                        <input
                            wire:key="takeover-switch-{{ $conversation->id }}-{{ $conversation->is_paused_for_human ? 'on' : 'off' }}"
                            id="takeover-{{ $conversation->id }}"
                            type="checkbox"
                            switch
                            @checked($conversation->is_paused_for_human)
                            @click.prevent="$wire.requestTakeoverConfirmation({{ $conversation->id }})"
                            class="w-11 h-6"
                        />
                    </div>
                </div>
            </div>
        @empty
            <div class="p-10 text-center space-y-2.5">
                <p class="text-sm font-medium text-stone-700">No matching conversations found</p>
                <p class="text-xs text-stone-500">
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
        <nav aria-label="Customer threads pagination" class="px-6 py-3 border-t border-stone-100 bg-stone-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-stone-600">
            <span>
                Showing <strong class="font-semibold text-stone-900">{{ $conversations->firstItem() ?? 0 }}–{{ $conversations->lastItem() ?? 0 }}</strong>
                of <strong class="font-semibold text-stone-900">{{ $conversations->total() }}</strong> loaded threads
            </span>

            <div class="inline-flex items-center gap-2">
                <button
                    type="button"
                    wire:click="previousPage"
                    @disabled($conversations->onFirstPage())
                    class="rounded-lg border border-stone-300 bg-white hover:bg-stone-50 disabled:opacity-45 disabled:cursor-not-allowed px-3 py-1.5 text-xs font-semibold text-stone-700 transition cursor-pointer"
                >
                    Previous
                </button>
                <span class="px-2 text-[11px] font-medium text-stone-500">
                    Page {{ $conversations->currentPage() }} of {{ $conversations->lastPage() }}
                </span>
                <button
                    type="button"
                    wire:click="goToNextPage"
                    wire:loading.attr="disabled"
                    wire:target="goToNextPage"
                    @disabled(! $conversations->hasMorePages() && ! $hasRemoteNextBrowse && ! $hasRemoteNextSearch)
                    class="inline-flex items-center gap-1.5 rounded-lg border border-stone-300 bg-white hover:bg-stone-50 disabled:opacity-45 disabled:cursor-not-allowed px-3 py-1.5 text-xs font-semibold text-stone-700 transition cursor-pointer"
                >
                    <progress wire:loading wire:target="goToNextPage" aria-label="Loading next threads" class="loading-spinner text-stone-600"></progress>
                    <span wire:loading.remove wire:target="goToNextPage">Next</span>
                    <span wire:loading wire:target="goToNextPage">Loading...</span>
                </button>
            </div>
        </nav>
    @endif

    <!-- Native <dialog> Modal with Thread & Details Tabs -->
    <dialog
        wire:ignore.self
        id="conversation-thread-dialog"
        aria-labelledby="thread-modal-title"
        closedby="any"
        x-data="{
            previewId: null,
            previewName: '',
            previewInitials: 'C',
            openDialog() {
                if (!this.$el.open) {
                    this.$el.showModal();
                }
            },
            closeDialog() {
                this.previewId = null;
                if (this.$el.open) {
                    this.$el.close();
                }
            }
        }"
        @open-thread-preview.window="previewId = $event.detail.id; previewName = $event.detail.name; previewInitials = $event.detail.initials; openDialog()"
        @open-thread-dialog.window="previewId = null; openDialog()"
        x-effect="if ($wire.showThreadModal && $wire.selectedConversationId) { openDialog(); } else if (!previewId && !$wire.showThreadModal && $el.open) { $el.close(); }"
        @close="previewId = null; if ($wire.showThreadModal) $wire.closeThreadModal()"
        class="modern-dialog w-full max-w-2xl p-4"
    >
        @if($showThreadModal && $selectedConversation)
            @php
                $modalDisplayName = $selectedConversation->display_name;
                $modalInitials = collect(explode(' ', trim(ltrim($modalDisplayName, '@'))))
                    ->filter()
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->take(2)
                    ->implode('');
            @endphp
            <div
                x-show="previewId === null || previewId === {{ $selectedConversation->id }}"
                wire:key="thread-loader-{{ $selectedConversation->id }}"
                wire:init="loadSelectedThread"
                class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full overflow-hidden flex flex-col max-h-[calc(100dvh-3.5rem)]"
            >
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-stone-200 bg-stone-50 flex items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-stone-900 text-amber-400 flex items-center justify-center font-semibold text-xs shrink-0" aria-hidden="true">
                            {{ $modalInitials ?: 'C' }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 id="thread-modal-title" class="text-sm font-bold text-stone-900 truncate">
                                    {{ $modalDisplayName }}
                                </h1>
                                @if($selectedConversation->client_username)
                                    <span class="font-mono text-xs text-stone-500">
                                        {{ '@' . ltrim($selectedConversation->client_username, '@') }}
                                    </span>
                                @endif
                                @if($selectedConversation->platform === 'instagram')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-pink-50 text-pink-700 ring-1 ring-pink-600/20">
                                        Instagram DM
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-blue-50 text-blue-700 ring-1 ring-blue-600/20">
                                        Messenger
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-stone-500 mt-0.5">
                                {{ $selectedConversation->is_paused_for_human ? 'Human Takeover Active' : 'AI Auto-Responder Active' }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        autofocus
                        x-on:click="closeDialog()"
                        aria-label="Close conversation modal"
                        class="text-stone-500 hover:text-stone-800 text-lg leading-none px-1.5 py-1 cursor-pointer shrink-0"
                    >
                        &times;
                    </button>
                </div>

                @if($threadSyncNotice)
                    <div role="status" class="px-6 py-2 bg-amber-50 border-b border-amber-200/80 text-xs font-medium text-amber-800 flex items-center justify-between gap-2 shrink-0">
                        <span>{{ $threadSyncNotice }}</span>
                        <button type="button" wire:click="$set('threadSyncNotice', null)" aria-label="Dismiss thread notice" class="text-amber-700 hover:text-amber-900 cursor-pointer">&times;</button>
                    </div>
                @endif

                <div
                    wire:loading.flex
                    wire:target="loadSelectedThread"
                    class="px-6 py-2 bg-stone-100/90 border-b border-stone-200 text-xs font-medium text-stone-600 items-center gap-2 shrink-0"
                >
                    <progress aria-label="Checking latest messages from Meta" class="loading-spinner text-amber-600"></progress>
                    <span>Checking latest messages from Meta...</span>
                </div>

                <!-- Modal Tabs: Thread & Details -->
                <div
                    focusgroup="tablist nomemory"
                    role="tablist"
                    aria-label="Conversation views"
                    style="--tab-accent: #d97706;"
                    class="px-6 pt-3 border-b border-stone-200 flex items-center gap-6 text-xs font-semibold bg-white shrink-0"
                >
                    <button
                        type="button"
                        role="tab"
                        id="modal-tab-thread"
                        aria-selected="{{ $modalTab === 'thread' ? 'true' : 'false' }}"
                        @if($modalTab === 'thread') focusgroupstart @endif
                        wire:click="setModalTab('thread')"
                        class="flex-none pb-3 transition cursor-pointer inline-flex items-center gap-2 {{ $modalTab === 'thread' ? 'text-amber-700' : 'text-stone-500 hover:text-stone-800' }}"
                    >
                        <span>Thread</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] {{ $modalTab === 'thread' ? 'bg-amber-50 text-amber-800' : 'bg-stone-100 text-stone-600' }}">
                            {{ $selectedConversation->messages_count }}
                        </span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="modal-tab-details"
                        aria-selected="{{ $modalTab === 'details' ? 'true' : 'false' }}"
                        @if($modalTab === 'details') focusgroupstart @endif
                        wire:click="setModalTab('details')"
                        class="flex-none pb-3 transition cursor-pointer inline-flex items-center gap-2 {{ $modalTab === 'details' ? 'text-amber-700' : 'text-stone-500 hover:text-stone-800' }}"
                    >
                        <span>Details</span>
                    </button>
                </div>

                <!-- Tab 1: Thread Messages (Latest 10 + Auto-Load Older on Scroll Top) -->
                <div
                    wire:key="thread-scroller-{{ $selectedConversation->id }}"
                    role="tabpanel"
                    aria-labelledby="modal-tab-thread"
                    data-has-more="{{ $hasMoreMessages ? '1' : '0' }}"
                    @if($modalTab !== 'thread') hidden="until-found" @else tabindex="0" @endif
                    x-data="{
                        loadingOlder: false,
                        scrollToBottom() {
                            this.$nextTick(() => {
                                this.$el.scrollTop = this.$el.scrollHeight;
                            });
                        },
                        async loadOlder() {
                            if (this.loadingOlder || this.$el.dataset.hasMore !== '1') {
                                return;
                            }
                            this.loadingOlder = true;
                            const prevHeight = this.$el.scrollHeight;
                            try {
                                await $wire.loadOlderMessages();
                                this.$nextTick(() => {
                                    const delta = this.$el.scrollHeight - prevHeight;
                                    if (delta > 0) {
                                        this.$el.scrollTop += delta;
                                    }
                                });
                            } finally {
                                this.loadingOlder = false;
                            }
                        },
                        maybeLoadOlder() {
                            if (this.$el.scrollTop <= 24) {
                                this.loadOlder();
                            }
                        }
                    }"
                    x-init="scrollToBottom()"
                    x-on:thread-messages-loaded.window="scrollToBottom()"
                    @scroll.passive="maybeLoadOlder()"
                    class="flex-1 overflow-y-auto custom-scroller bg-stone-50/70 focus:outline-none"
                >
                    <div class="p-6 space-y-3">
                        @if($hasMoreMessages)
                            <div class="flex items-center justify-center pb-1">
                                <button
                                    type="button"
                                    x-on:click="loadOlder()"
                                    :disabled="loadingOlder"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white hover:bg-stone-50 disabled:opacity-60 px-3 py-1 text-[11px] font-medium text-stone-500 transition cursor-pointer"
                                >
                                    <progress x-show="loadingOlder" aria-label="Loading older messages" class="loading-spinner text-amber-600"></progress>
                                    <span x-show="!loadingOlder">Scroll up or click to load older messages</span>
                                    <span x-show="loadingOlder">Loading older messages...</span>
                                </button>
                            </div>
                        @elseif($threadMessages->isNotEmpty())
                            <p class="text-[11px] text-stone-400 text-center pb-1">Beginning of conversation</p>
                        @endif

                        @forelse($threadMessages as $msg)
                            @php $msgAttachments = is_array($msg->attachments) ? $msg->attachments : []; @endphp
                            @if($msg->role === 'user')
                                <div class="flex flex-col items-start gap-1.5">
                                    @if(trim((string) $msg->content) !== '')
                                        <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-xs leading-relaxed shadow-2xs bg-white border border-stone-200 text-stone-800 rounded-bl-xs">
                                            <div class="flex items-center justify-between gap-4 mb-1 text-[10px] text-stone-400">
                                                <span class="font-semibold uppercase">{{ $modalDisplayName }}</span>
                                                <span>{{ $msg->created_at?->timezone('Asia/Manila')->format('M d, h:i A') }}</span>
                                            </div>
                                            <div class="whitespace-pre-line">{{ $msg->content }}</div>
                                        </div>
                                    @endif
                                    @if(! empty($msgAttachments))
                                        <div class="max-w-[85%] rounded-2xl border border-stone-200 bg-white p-2 shadow-2xs grid {{ count($msgAttachments) === 1 ? 'grid-cols-1' : (count($msgAttachments) === 2 ? 'grid-cols-2' : 'grid-cols-3') }} gap-1.5">
                                            @foreach($msgAttachments as $att)
                                                <a href="{{ $att['url'] }}" target="_blank" rel="noopener" class="group block rounded-xl overflow-hidden border border-stone-200 bg-stone-50">
                                                    <img src="{{ $att['url'] }}" alt="{{ $att['name'] ?: 'Customer attachment' }}" loading="lazy" class="w-full {{ count($msgAttachments) === 1 ? 'max-h-60' : 'h-28' }} object-cover group-hover:scale-[1.02] motion-reduce:transform-none transition duration-200" />
                                                    <span class="visually-hidden">{{ $att['name'] ?: 'Customer attachment' }} (opens in new tab)</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @else
                                @php
                                    $msgSegments = \App\Models\ReplyTemplate::parseReplySegments((string) $msg->content);
                                    $singleImageMap = \App\Models\ReplyTemplate::singleImageAssetMap();
                                @endphp
                                @foreach($msgSegments as $seg)
                                    @if($seg['type'] === 'text')
                                        <div class="flex justify-end">
                                            <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-xs leading-relaxed shadow-2xs bg-stone-900 text-stone-100 rounded-br-xs">
                                                <div class="flex items-center justify-between gap-4 mb-1 text-[10px] text-amber-400">
                                                    <span class="font-semibold uppercase">áscents AI</span>
                                                    <span>{{ $msg->created_at?->timezone('Asia/Manila')->format('M d, h:i A') }}</span>
                                                </div>
                                                <div class="whitespace-pre-line">{{ $seg['content'] }}</div>
                                            </div>
                                        </div>
                                    @elseif(isset($singleImageMap[$seg['type']]))
                                        <div class="flex justify-end">
                                            <div class="rounded-2xl px-3 py-2 text-[11px] bg-stone-900 text-amber-300 border border-stone-800 rounded-br-xs">
                                                📎 {{ $singleImageMap[$seg['type']]['label'] }}
                                            </div>
                                        </div>
                                    @elseif($seg['type'] === 'package_images')
                                        <div class="flex justify-end">
                                            <div class="rounded-2xl px-3 py-2 text-[11px] bg-stone-900 text-emerald-300 border border-stone-800 rounded-br-xs">
                                                📎 Sent 5 Package, Scent &amp; Social images
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                                @if(! empty($msgAttachments))
                                    <div class="flex justify-end">
                                        <div class="max-w-[85%] rounded-2xl border border-stone-200 bg-white p-2 shadow-2xs grid {{ count($msgAttachments) === 1 ? 'grid-cols-1' : (count($msgAttachments) === 2 ? 'grid-cols-2' : 'grid-cols-3') }} gap-1.5">
                                            @foreach($msgAttachments as $att)
                                                <a href="{{ $att['url'] }}" target="_blank" rel="noopener" class="group block rounded-xl overflow-hidden border border-stone-200 bg-stone-50">
                                                    <img src="{{ $att['url'] }}" alt="{{ $att['name'] ?: 'Sent image attachment' }}" loading="lazy" class="w-full {{ count($msgAttachments) === 1 ? 'max-h-60' : 'h-28' }} object-cover group-hover:scale-[1.02] motion-reduce:transform-none transition duration-200" />
                                                    <span class="visually-hidden">{{ $att['name'] ?: 'Sent image attachment' }} (opens in new tab)</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endif
                        @empty
                            <p class="text-xs text-stone-500 text-center py-8">No messages recorded in this conversation yet.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Tab 2: Client & Conversation Details -->
                <div
                    role="tabpanel"
                    aria-labelledby="modal-tab-details"
                    @if($modalTab !== 'details') hidden="until-found" @else tabindex="0" @endif
                    class="flex-1 overflow-y-auto custom-scroller bg-white focus:outline-none"
                >
                    <div class="p-6 space-y-5">
                        @if($profileSyncNotice)
                            <div role="status" class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs font-medium text-amber-900">
                                {{ $profileSyncNotice }}
                            </div>
                        @endif

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="rounded-xl border border-stone-200 bg-stone-50/60 p-3.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Client Name</dt>
                                <dd class="mt-1 font-semibold text-stone-900 text-sm">{{ $modalDisplayName }}</dd>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-stone-50/60 p-3.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Username</dt>
                                <dd class="mt-1 font-mono text-stone-800">
                                    {{ $selectedConversation->client_username ? '@' . ltrim($selectedConversation->client_username, '@') : 'Not available' }}
                                </dd>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-stone-50/60 p-3.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Platform</dt>
                                <dd class="mt-1 font-medium text-stone-900">
                                    {{ $selectedConversation->platform === 'instagram' ? 'Instagram Direct Messages' : 'Facebook Messenger' }}
                                </dd>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-stone-50/60 p-3.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Meta Sender PSID</dt>
                                <dd class="mt-1 font-mono text-stone-700 break-all">{{ $selectedConversation->sender_psid }}</dd>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-stone-50/60 p-3.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Messages Logged</dt>
                                <dd class="mt-1 font-semibold text-stone-900">
                                    {{ $selectedConversation->messages_count }} {{ Str::plural('message', $selectedConversation->messages_count) }}
                                </dd>
                            </div>

                            <div class="rounded-xl border border-stone-200 bg-stone-50/60 p-3.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Last Activity</dt>
                                <dd class="mt-1 text-stone-800">
                                    {{ $selectedConversation->updated_at?->timezone('Asia/Manila')->format('M d, Y h:i A') }} PHT
                                </dd>
                            </div>
                        </dl>

                        <div class="rounded-xl border border-stone-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-stone-50/40">
                            <div>
                                <p class="text-xs font-semibold text-stone-900">Human Takeover Mode</p>
                                <p class="text-[11px] text-stone-500 mt-0.5">
                                    Switch to manual replies for this client when coordinating directly in Meta Business Suite.
                                </p>
                            </div>
                            <label for="modal-takeover-{{ $selectedConversation->id }}" class="inline-flex items-center gap-2.5 cursor-pointer shrink-0">
                                <span class="text-xs font-medium {{ $selectedConversation->is_paused_for_human ? 'text-amber-700' : 'text-stone-600' }}">
                                    {{ $selectedConversation->is_paused_for_human ? 'Human Takeover On' : 'AI Active' }}
                                </span>
                                <input
                                    wire:key="modal-takeover-switch-{{ $selectedConversation->id }}-{{ $selectedConversation->is_paused_for_human ? 'on' : 'off' }}"
                                    id="modal-takeover-{{ $selectedConversation->id }}"
                                    type="checkbox"
                                    switch
                                    @checked($selectedConversation->is_paused_for_human)
                                    @click.prevent="$wire.requestTakeoverConfirmation({{ $selectedConversation->id }})"
                                    class="w-11 h-6"
                                />
                            </label>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                            <button
                                type="button"
                                wire:click="syncClientProfile({{ $selectedConversation->id }})"
                                class="rounded-xl border border-stone-300 bg-white hover:bg-stone-50 px-3.5 py-2 text-xs font-medium text-stone-700 transition cursor-pointer"
                            >
                                Sync Profile from Meta
                            </button>

                            <button
                                type="button"
                                x-on:click="closeDialog()"
                                class="rounded-xl bg-stone-900 hover:bg-stone-800 px-4 py-2 text-xs font-semibold text-white transition cursor-pointer"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Instant 0ms Loading Preview while Livewire fetches the selected thread -->
        <div
            x-show="previewId !== null && (!@js((bool) ($showThreadModal && $selectedConversation)) || previewId !== @js($selectedConversation?->id))"
            x-cloak
            class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full overflow-hidden flex flex-col"
        >
            <div class="px-6 py-4 border-b border-stone-200 bg-stone-50 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-stone-900 text-amber-400 flex items-center justify-center font-semibold text-xs shrink-0" aria-hidden="true" x-text="previewInitials || 'C'"></div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-stone-900 truncate" x-text="previewName || 'Loading thread...'"></p>
                        <p class="text-[11px] text-stone-500 mt-0.5">Opening conversation...</p>
                    </div>
                </div>
                <button
                    type="button"
                    x-on:click="closeDialog()"
                    aria-label="Close conversation modal"
                    class="text-stone-500 hover:text-stone-800 text-lg leading-none px-1.5 py-1 cursor-pointer shrink-0"
                >
                    &times;
                </button>
            </div>
            <div class="px-6 py-12 flex items-center justify-center gap-2.5 text-xs font-medium text-stone-500 bg-stone-50/70">
                <progress aria-label="Loading conversation" class="loading-spinner text-amber-600"></progress>
                <span>Loading latest 10 messages...</span>
            </div>
        </div>
    </dialog>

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
            <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between {{ $isCurrentlyPaused ? 'bg-emerald-50/70' : 'bg-amber-50/70' }}">
                    <div class="flex items-center gap-2.5">
                        <span aria-hidden="true" class="inline-flex items-center justify-center w-8 h-8 rounded-xl {{ $isCurrentlyPaused ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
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
                        <h1 id="takeover-confirm-title" class="text-sm font-bold text-stone-900">
                            {{ $isCurrentlyPaused ? 'Return Thread to AI Auto-Responder?' : 'Enable Human Takeover?' }}
                        </h1>
                    </div>
                    <button
                        type="button"
                        command="close"
                        commandfor="takeover-confirm-dialog"
                        wire:click="cancelTakeoverConfirmation"
                        aria-label="Close confirmation dialog"
                        class="text-stone-500 hover:text-stone-800 text-lg leading-none px-1.5 py-1 cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-xs leading-relaxed text-stone-600">
                        @if($isCurrentlyPaused)
                            Disable Human Takeover for <strong>{{ $targetClientName }}</strong>? The Gemini AI concierge will resume replying automatically to new messages from this client.
                        @else
                            Turn on Human Takeover for <strong>{{ $targetClientName }}</strong>? Automated AI replies will stop for this client so you can reply manually in Meta Business Suite.
                        @endif
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-stone-100">
                        <button
                            type="button"
                            autofocus
                            command="close"
                            commandfor="takeover-confirm-dialog"
                            wire:click="cancelTakeoverConfirmation"
                            class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="confirmTakeoverToggle"
                            class="rounded-xl px-4 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer {{ $isCurrentlyPaused ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700' }}"
                        >
                            {{ $isCurrentlyPaused ? 'Yes, Resume AI' : 'Yes, Enable Human Takeover' }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </dialog>
</section>
