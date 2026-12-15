<x-layouts.app title="Bot Dashboard">
    <h1 class="visually-hidden">Bot Control Dashboard</h1>

    <div
        class="space-y-6"
        x-data="{
            activeTab: 'threads',
            tabs: ['threads', 'sandbox', 'prompt', 'templates', 'extractor'],
            selectTab(tab) {
                if (!this.tabs.includes(tab)) return;
                this.activeTab = tab;
                this.$nextTick(() => {
                    const btn = document.getElementById('tab-' + tab);
                    if (btn) btn.scrollIntoView({ block: 'nearest', inline: 'nearest', container: 'nearest' });
                });
            },
            handleTabKeydown(e, currentTab) {
                const idx = this.tabs.indexOf(currentTab);
                let nextIdx = null;
                if (e.key === 'ArrowRight') nextIdx = (idx + 1) % this.tabs.length;
                else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + this.tabs.length) % this.tabs.length;
                else if (e.key === 'Home') nextIdx = 0;
                else if (e.key === 'End') nextIdx = this.tabs.length - 1;
                if (nextIdx !== null) {
                    e.preventDefault();
                    const nextTab = this.tabs[nextIdx];
                    this.selectTab(nextTab);
                    document.getElementById('tab-' + nextTab)?.focus();
                }
            }
        }"
    >
        <!-- Persistent Global AI Auto-Responder Kill-Switch Bar -->
        <livewire:bot-settings-manager mode="kill-switch" />

        <!-- Section Navigation (Stitch Rounded-Full Pill Tabs) -->
        <div
            focusgroup="tablist nomemory"
            role="tablist"
            aria-label="Bot Dashboard sections"
            class="flex flex-wrap items-center gap-2"
        >
            <button
                type="button"
                role="tab"
                id="tab-threads"
                aria-selected="true"
                x-bind:aria-selected="(activeTab === 'threads').toString()"
                x-bind:tabindex="activeTab === 'threads' ? 0 : -1"
                focusgroupstart
                @click="selectTab('threads')"
                @keydown="handleTabKeydown($event, 'threads')"
                :class="activeTab === 'threads' ? 'bg-espresso text-white border-espresso shadow-xs' : 'bg-surface-card border-outline-variant text-on-surface-variant hover:text-on-surface hover:bg-surface-container'"
                class="pill-tab flex-none inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-sm font-medium transition cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                </svg>
                <span>Active Customer Threads</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-sandbox"
                aria-selected="false"
                x-bind:aria-selected="(activeTab === 'sandbox').toString()"
                x-bind:tabindex="activeTab === 'sandbox' ? 0 : -1"
                @click="selectTab('sandbox')"
                @keydown="handleTabKeydown($event, 'sandbox')"
                :class="activeTab === 'sandbox' ? 'bg-espresso text-white border-espresso shadow-xs' : 'bg-surface-card border-outline-variant text-on-surface-variant hover:text-on-surface hover:bg-surface-container'"
                class="pill-tab flex-none inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-sm font-medium transition cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                <span>Test Prompt Sandbox</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-prompt"
                aria-selected="false"
                x-bind:aria-selected="(activeTab === 'prompt').toString()"
                x-bind:tabindex="activeTab === 'prompt' ? 0 : -1"
                @click="selectTab('prompt')"
                @keydown="handleTabKeydown($event, 'prompt')"
                :class="activeTab === 'prompt' ? 'bg-espresso text-white border-espresso shadow-xs' : 'bg-surface-card border-outline-variant text-on-surface-variant hover:text-on-surface hover:bg-surface-container'"
                class="pill-tab flex-none inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-sm font-medium transition cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>System Prompt &amp; Model</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-templates"
                aria-selected="false"
                x-bind:aria-selected="(activeTab === 'templates').toString()"
                x-bind:tabindex="activeTab === 'templates' ? 0 : -1"
                @click="selectTab('templates')"
                @keydown="handleTabKeydown($event, 'templates')"
                :class="activeTab === 'templates' ? 'bg-espresso text-white border-espresso shadow-xs' : 'bg-surface-card border-outline-variant text-on-surface-variant hover:text-on-surface hover:bg-surface-container'"
                class="pill-tab flex-none inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-sm font-medium transition cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>Saved Replies &amp; Templates</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-extractor"
                aria-selected="false"
                x-bind:aria-selected="(activeTab === 'extractor').toString()"
                x-bind:tabindex="activeTab === 'extractor' ? 0 : -1"
                @click="selectTab('extractor')"
                @keydown="handleTabKeydown($event, 'extractor')"
                :class="activeTab === 'extractor' ? 'bg-espresso text-white border-espresso shadow-xs' : 'bg-surface-card border-outline-variant text-on-surface-variant hover:text-on-surface hover:bg-surface-container'"
                class="pill-tab flex-none inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-sm font-medium transition cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
                <span>Style Extractor</span>
            </button>
        </div>

        <!-- Tab Panels (hidden="until-found" preserves Livewire state & native Find-in-Page) -->
        <div
            role="tabpanel"
            aria-labelledby="tab-threads"
            x-bind:tabindex="activeTab === 'threads' ? 0 : false"
            x-bind:hidden="activeTab !== 'threads' ? 'until-found' : false"
            @beforematch="selectTab('threads')"
            class="focus:outline-none"
        >
            <livewire:conversation-monitor />
        </div>

        <div
            role="tabpanel"
            aria-labelledby="tab-sandbox"
            hidden="until-found"
            x-bind:tabindex="activeTab === 'sandbox' ? 0 : false"
            x-bind:hidden="activeTab !== 'sandbox' ? 'until-found' : false"
            @beforematch="selectTab('sandbox')"
            class="focus:outline-none"
        >
            <livewire:bot-settings-manager mode="sandbox" />
        </div>

        <div
            role="tabpanel"
            aria-labelledby="tab-prompt"
            hidden="until-found"
            x-bind:tabindex="activeTab === 'prompt' ? 0 : false"
            x-bind:hidden="activeTab !== 'prompt' ? 'until-found' : false"
            @beforematch="selectTab('prompt')"
            class="focus:outline-none"
        >
            <livewire:bot-settings-manager mode="prompt" />
        </div>

        <div
            role="tabpanel"
            aria-labelledby="tab-templates"
            hidden="until-found"
            x-bind:tabindex="activeTab === 'templates' ? 0 : false"
            x-bind:hidden="activeTab !== 'templates' ? 'until-found' : false"
            @beforematch="selectTab('templates')"
            class="focus:outline-none"
        >
            <livewire:template-manager />
        </div>

        <div
            role="tabpanel"
            aria-labelledby="tab-extractor"
            hidden="until-found"
            x-bind:tabindex="activeTab === 'extractor' ? 0 : false"
            x-bind:hidden="activeTab !== 'extractor' ? 'until-found' : false"
            @beforematch="selectTab('extractor')"
            class="focus:outline-none"
        >
            <livewire:style-analyzer />
        </div>
    </div>
</x-layouts.app>
