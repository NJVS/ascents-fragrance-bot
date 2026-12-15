/**
 * Progressive enhancement helpers aligned with Modern Web Guidance:
 * 1. Polyfill <input type="checkbox" switch> semantics/appearance via root class so Livewire DOM morphing never strips switch styling.
 * 2. Announce transient toast status messages via ariaNotify() with centralized live-region fallback.
 */
if (!('switch' in HTMLInputElement.prototype)) {
    document.documentElement.classList.add('no-native-switch');

    const syncSwitchAria = (input) => {
        if (!(input instanceof HTMLInputElement) || !input.hasAttribute('switch')) {
            return;
        }
        input.setAttribute('role', 'switch');
        input.setAttribute('aria-checked', input.checked ? 'true' : 'false');
    };

    const enhanceSwitches = (root = document) => {
        root.querySelectorAll('input[type="checkbox"][switch]').forEach(syncSwitchAria);
    };

    document.addEventListener('DOMContentLoaded', () => enhanceSwitches());
    document.addEventListener('livewire:navigated', () => enhanceSwitches());
    document.addEventListener('livewire:init', () => {
        if (window.Livewire?.hook) {
            const handleMorph = ({ el }) => {
                if (el instanceof HTMLInputElement && el.hasAttribute('switch')) {
                    syncSwitchAria(el);
                } else if (el instanceof HTMLElement) {
                    enhanceSwitches(el);
                }
            };
            window.Livewire.hook('morph.updated', handleMorph);
            window.Livewire.hook('morph.added', handleMorph);
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.hasAttribute('switch')) {
            syncSwitchAria(event.target);
        }
    });
}

window.announceStatusMessage = (message) => {
    const text = typeof message === 'string' ? message.trim() : '';
    if (!text) {
        return;
    }

    if (typeof document.ariaNotify === 'function') {
        document.ariaNotify(text);
        return;
    }

    const region = document.getElementById('app-live-region');
    if (region) {
        region.textContent = '';
        requestAnimationFrame(() => {
            region.textContent = text;
        });
    }
};

/**
 * Notify open Alpine thread modal whenever Livewire updates the conversation list (e.g. 5s live poll).
 */
document.addEventListener('livewire:init', () => {
    if (window.Livewire?.hook) {
        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                window.dispatchEvent(new CustomEvent('threads-list-updated'));
            });
        });
    }
});

/**
 * Instant client-cached chat viewer with Stale-While-Revalidate, 150ms hover prefetch,
 * native AbortController cancellation on fast close/misclick, and scroll-to-top older pagination.
 */
window.ascentsThreadViewer = (csrfToken) => ({
    activeId: null,
    tab: 'thread',
    conversation: null,
    messages: [],
    hasMore: false,
    olderUrl: null,
    loadingInitial: false,
    loadingOlder: false,
    syncingProfile: false,
    profileNotice: null,
    pinnedToBottom: true,
    cache: new Map(),
    activeController: null,
    prefetchController: null,
    prefetchTimer: null,

    putCache(id, entry) {
        if (this.cache.has(id)) {
            this.cache.delete(id);
        }
        this.cache.set(id, entry);
        if (this.cache.size > 15) {
            const oldestKey = this.cache.keys().next().value;
            this.cache.delete(oldestKey);
        }
    },

    abortActive() {
        if (this.activeController) {
            this.activeController.abort();
            this.activeController = null;
        }
    },

    cancelPrefetch() {
        if (this.prefetchTimer) {
            clearTimeout(this.prefetchTimer);
            this.prefetchTimer = null;
        }
        if (this.prefetchController) {
            this.prefetchController.abort();
            this.prefetchController = null;
        }
    },

    schedulePrefetch(id, messagesCount, updatedAtTs) {
        this.cancelPrefetch();
        if (this.activeId === id) {
            return;
        }
        const existing = this.cache.get(id);
        if (existing && existing.conversation.messages_count === messagesCount && existing.conversation.updated_at_ts === updatedAtTs) {
            return;
        }

        this.prefetchTimer = setTimeout(async () => {
            const controller = new AbortController();
            this.prefetchController = controller;
            try {
                const res = await fetch(`/conversations/${id}/messages?limit=10`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                this.putCache(id, data);
            } catch (err) {
                // Ignore AbortError or transient hover prefetch failures
            } finally {
                if (this.prefetchController === controller) {
                    this.prefetchController = null;
                }
            }
        }, 150);
    },

    async openThread(meta) {
        this.cancelPrefetch();
        this.abortActive();

        const id = meta.id;
        this.activeId = id;
        this.tab = 'thread';
        this.profileNotice = null;
        this.loadingOlder = false;

        const dialog = this.$refs.threadDialog;
        if (dialog && !dialog.open) {
            dialog.showModal();
        } else if (this.$refs.threadPanel && window.innerWidth < 1024) {
            this.$nextTick(() => {
                this.$refs.threadPanel?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        const cached = this.cache.get(id);
        const isCacheFresh = cached
            && cached.conversation.messages_count === meta.messages_count
            && cached.conversation.updated_at_ts === meta.updated_at_ts;

        if (cached) {
            this.conversation = { ...cached.conversation, is_paused_for_human: meta.is_paused_for_human };
            this.messages = cached.messages;
            this.hasMore = cached.has_more;
            this.olderUrl = cached.older_url;
            this.loadingInitial = false;
            this.scrollToBottom();
        } else {
            this.conversation = meta;
            this.messages = [];
            this.hasMore = false;
            this.olderUrl = null;
            this.loadingInitial = true;
        }

        const controller = new AbortController();
        this.activeController = controller;

        try {
            if (!isCacheFresh) {
                const res = await fetch(`/conversations/${id}/messages?limit=10`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!res.ok || controller.signal.aborted || this.activeId !== id) {
                    return;
                }
                const data = await res.json();
                if (controller.signal.aborted || this.activeId !== id) {
                    return;
                }
                this.putCache(id, data);
                this.conversation = data.conversation;
                this.messages = data.messages;
                this.hasMore = data.has_more;
                this.olderUrl = data.older_url;
                this.loadingInitial = false;
                this.scrollToBottom();
            }

            // Silent background Meta refresh (no loading banner; aborted immediately if user closes modal)
            this.syncMetaSilently(id, controller.signal);
        } catch (err) {
            if (err?.name !== 'AbortError' && this.activeId === id) {
                this.loadingInitial = false;
            }
        }
    },

    async syncMetaSilently(id, signal) {
        try {
            const res = await fetch(`/conversations/${id}/sync-meta`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                signal,
            });
            if (!res.ok || signal.aborted || this.activeId !== id) {
                return;
            }
            const data = await res.json();
            if (signal.aborted || this.activeId !== id) {
                return;
            }

            if (data.older_url !== undefined) {
                this.olderUrl = data.older_url;
            }

            if (data.synced && Array.isArray(data.messages)) {
                const scroller = this.$refs.messageScroller;
                const wasNearBottom = !scroller || (scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 90);

                // Preserve any older messages already loaded above the latest 10
                const merged = this.mergeLatestMessages(this.messages, data.messages);
                this.conversation = data.conversation;
                this.messages = merged;
                this.hasMore = data.has_more || (data.conversation.messages_count > merged.length);
                this.olderUrl = data.older_url;

                this.putCache(id, {
                    conversation: this.conversation,
                    messages: this.messages,
                    has_more: this.hasMore,
                    older_url: this.olderUrl,
                });

                if (wasNearBottom) {
                    this.scrollToBottom();
                }
            }
        } catch (err) {
            // Silently ignore AbortError or background sync network hiccups
        }
    },

    sortMessagesChronologically(list) {
        return list.sort((a, b) => {
            const timeDiff = Number(a.created_at_ts || 0) - Number(b.created_at_ts || 0);
            if (timeDiff !== 0) {
                return timeDiff;
            }
            return Number(a.id || 0) - Number(b.id || 0);
        });
    },

    mergeLatestMessages(existing, latest) {
        const byId = new Map();
        existing.forEach((m) => byId.set(m.id, m));
        latest.forEach((m) => byId.set(m.id, m));
        return this.sortMessagesChronologically(Array.from(byId.values()));
    },

    async refreshIfListChanged() {
        if (!this.activeId || this.loadingInitial || this.loadingOlder) {
            return;
        }
        const row = document.getElementById(`conv-row-${this.activeId}`);
        if (!row || !this.conversation) {
            return;
        }
        const latestCount = Number(row.dataset.count || 0);
        const latestTs = Number(row.dataset.updated || 0);
        if (latestCount === this.conversation.messages_count && latestTs === this.conversation.updated_at_ts) {
            return;
        }

        const id = this.activeId;
        try {
            const res = await fetch(`/conversations/${id}/messages?limit=10`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok || this.activeId !== id) {
                return;
            }
            const data = await res.json();
            if (this.activeId !== id) {
                return;
            }
            const scroller = this.$refs.messageScroller;
            const wasNearBottom = !scroller || (scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 90);

            this.conversation = data.conversation;
            this.messages = this.mergeLatestMessages(this.messages, data.messages);
            this.hasMore = data.has_more || (data.conversation.messages_count > this.messages.length);
            this.putCache(id, {
                conversation: this.conversation,
                messages: this.messages,
                has_more: this.hasMore,
                older_url: this.olderUrl,
            });

            if (wasNearBottom) {
                this.scrollToBottom();
            }
        } catch (err) {
            // Ignore transient background poll errors
        }
    },

    async loadOlder() {
        if (this.loadingOlder || this.loadingInitial || !this.hasMore || !this.activeId || this.messages.length === 0) {
            return;
        }

        const id = this.activeId;
        const scroller = this.$refs.messageScroller;
        const prevHeight = scroller ? scroller.scrollHeight : 0;
        this.loadingOlder = true;

        try {
            const res = await fetch(`/conversations/${id}/older-messages`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    before_id: this.messages[0].id,
                    older_url: this.olderUrl,
                }),
                signal: this.activeController?.signal,
            });
            if (!res.ok || this.activeId !== id) {
                return;
            }
            const data = await res.json();
            if (this.activeId !== id) {
                return;
            }

            if (Array.isArray(data.messages) && data.messages.length > 0) {
                this.messages = this.mergeLatestMessages(data.messages, this.messages);
            }

            this.hasMore = Boolean(data.has_more);
            this.olderUrl = data.older_url || null;
            if (this.conversation && typeof data.total_count === 'number') {
                this.conversation = { ...this.conversation, messages_count: data.total_count };
            }

            this.putCache(id, {
                conversation: this.conversation,
                messages: this.messages,
                has_more: this.hasMore,
                older_url: this.olderUrl,
            });

            this.$nextTick(() => {
                if (scroller) {
                    const delta = scroller.scrollHeight - prevHeight;
                    if (delta > 0) {
                        scroller.scrollTop += delta;
                    }
                }
            });
        } catch (err) {
            // Ignore AbortError
        } finally {
            this.loadingOlder = false;
        }
    },

    maybeLoadOlder() {
        const scroller = this.$refs.messageScroller;
        if (!scroller) {
            return;
        }
        this.pinnedToBottom = (scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight) < 90;
        if (scroller.scrollTop <= 24) {
            this.loadOlder();
        }
    },

    async syncProfile() {
        if (!this.activeId || this.syncingProfile) {
            return;
        }
        const id = this.activeId;
        this.syncingProfile = true;
        this.profileNotice = null;
        try {
            const res = await fetch(`/conversations/${id}/sync-profile`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            if (!res.ok || this.activeId !== id) {
                return;
            }
            const data = await res.json();
            if (this.activeId !== id) {
                return;
            }
            this.profileNotice = data.notice || null;
            if (data.conversation) {
                this.conversation = data.conversation;
                this.putCache(id, {
                    conversation: this.conversation,
                    messages: this.messages,
                    has_more: this.hasMore,
                    older_url: this.olderUrl,
                });
            }
        } finally {
            this.syncingProfile = false;
        }
    },

    handleTakeoverUpdated(detail) {
        if (!detail || !detail.id) {
            return;
        }
        const cached = this.cache.get(detail.id);
        if (cached) {
            cached.conversation.is_paused_for_human = Boolean(detail.isPaused);
        }
        if (this.activeId === detail.id && this.conversation) {
            this.conversation = {
                ...this.conversation,
                is_paused_for_human: Boolean(detail.isPaused),
            };
        }
    },

    scrollToBottom() {
        this.pinnedToBottom = true;
        this.$nextTick(() => {
            requestAnimationFrame(() => {
                const scroller = this.$refs.messageScroller;
                if (scroller) {
                    scroller.scrollTop = scroller.scrollHeight;
                }
            });
        });
    },

    pinBottomIfNearEnd() {
        if (this.loadingOlder || !this.pinnedToBottom) {
            return;
        }
        const scroller = this.$refs.messageScroller;
        if (scroller) {
            scroller.scrollTop = scroller.scrollHeight;
        }
    },

    closeModal() {
        this.abortActive();
        this.activeId = null;
        this.loadingInitial = false;
        this.loadingOlder = false;
        this.profileNotice = null;
        const dialog = this.$refs.threadDialog;
        if (dialog && dialog.open) {
            dialog.close();
        }
    },

    onDialogClose() {
        this.abortActive();
        this.activeId = null;
        this.loadingInitial = false;
        this.loadingOlder = false;
        this.profileNotice = null;
    },
});
