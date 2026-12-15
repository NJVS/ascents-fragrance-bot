<div class="space-y-6">
    <!-- Persistent Popover API Toast Notification Region -->
    <div role="region" aria-label="Notifications">
        @if($toastMessage)
            <div
                id="admin-role-toast"
                popover="manual"
                x-data
                x-init="$el.showPopover?.(); window.announceStatusMessage?.(@js($toastMessage))"
                class="toast-popover rounded-xl bg-live-container border border-emerald-live/25 px-4 py-3 text-xs font-semibold text-on-live-container flex items-center justify-between gap-3 shadow-lg"
                role="status"
            >
                <div class="flex items-center gap-2.5">
                    <svg aria-hidden="true" class="w-4 h-4 text-emerald-live shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ $toastMessage }}</span>
                </div>
                <button
                    type="button"
                    popovertarget="admin-role-toast"
                    popovertargetaction="hide"
                    wire:click="$set('toastMessage', null)"
                    aria-label="Dismiss notification"
                    class="text-on-live-container hover:text-on-surface px-1 cursor-pointer"
                >
                    &times;
                </button>
            </div>
        @endif
    </div>

    @if($errorMessage)
        <div class="rounded-xl bg-rose-container border border-rose-alert/25 px-4 py-3 text-xs font-medium text-on-rose-container flex items-center justify-between" role="alert">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" aria-label="Dismiss error" class="text-on-rose-container hover:text-on-surface px-1.5 py-0.5 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- App Roles & Team Management Card -->
    <div class="bg-surface-card rounded-2xl border border-outline-variant shadow-xs overflow-hidden">
        <!-- Top Header & "+ Add Person" Action Button -->
        <div class="px-4 sm:px-6 pt-5 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-xl font-semibold text-on-surface tracking-tight">App Roles &mdash; áscents FRAGRANCE</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-messenger-container text-on-messenger-container">
                        Meta Business Suite Access
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-on-surface-variant mt-1">
                    Only people listed in App Roles are authorized to sign in to manage the AI Inbox.
                </p>
            </div>

            @if(auth()->user()?->role === 'admin')
                <button
                    type="button"
                    wire:click="openAddModal"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] rounded-xl bg-primary hover:bg-primary-hover px-4 py-2 text-sm font-medium text-white shadow-2xs transition cursor-pointer shrink-0"
                >
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add Person</span>
                </button>
            @endif
        </div>

        <!-- Accessible Underline Tab Bar Header -->
        <div
            focusgroup="tablist nomemory"
            role="tablist"
            aria-label="Filter team roles"
            style="--tab-accent: #b45309;"
            class="px-4 sm:px-6 border-b border-outline-variant flex items-center gap-6 overflow-x-auto custom-scroller"
        >
            <button
                type="button"
                role="tab"
                id="tab-all-roles"
                aria-selected="{{ $activeTab === 'all' ? 'true' : 'false' }}"
                @if($activeTab === 'all') focusgroupstart @endif
                wire:click="setTab('all')"
                class="flex-none min-h-[44px] px-1 text-sm font-medium transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'all' ? 'text-on-surface' : 'text-on-surface-variant hover:text-on-surface' }}"
            >
                <span>All roles</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-xs {{ $activeTab === 'all' ? 'bg-amber-container text-on-amber-container' : 'bg-surface-container text-on-surface-variant' }}">{{ $totalCount }}</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-admin-roles"
                aria-selected="{{ $activeTab === 'admin' ? 'true' : 'false' }}"
                @if($activeTab === 'admin') focusgroupstart @endif
                wire:click="setTab('admin')"
                class="flex-none min-h-[44px] px-1 text-sm font-medium transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'admin' ? 'text-on-surface' : 'text-on-surface-variant hover:text-on-surface' }}"
            >
                <span>Administrators</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-xs {{ $activeTab === 'admin' ? 'bg-amber-container text-on-amber-container' : 'bg-surface-container text-on-surface-variant' }}">{{ $adminCount }}</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-developer-roles"
                aria-selected="{{ $activeTab === 'developer' ? 'true' : 'false' }}"
                @if($activeTab === 'developer') focusgroupstart @endif
                wire:click="setTab('developer')"
                class="flex-none min-h-[44px] px-1 text-sm font-medium transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'developer' ? 'text-on-surface' : 'text-on-surface-variant hover:text-on-surface' }}"
            >
                <span>Developers</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-xs {{ $activeTab === 'developer' ? 'bg-amber-container text-on-amber-container' : 'bg-surface-container text-on-surface-variant' }}">{{ $developerCount }}</span>
            </button>
        </div>

        <!-- Roles Table -->
        <div
            role="tabpanel"
            aria-labelledby="{{ $activeTab === 'admin' ? 'tab-admin-roles' : ($activeTab === 'developer' ? 'tab-developer-roles' : 'tab-all-roles') }}"
            class="overflow-x-auto custom-scroller"
        >
            <table class="min-w-full divide-y divide-outline-variant text-left text-sm">
                <caption class="visually-hidden">Authorized administrators and developers</caption>
                <thead class="bg-surface text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                        <th scope="col" class="px-4 sm:px-6 py-3.5">Name &amp; Account</th>
                        <th scope="col" class="px-4 sm:px-6 py-3.5">Role</th>
                        <th scope="col" class="px-4 sm:px-6 py-3.5">Status</th>
                        <th scope="col" class="px-4 sm:px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant bg-surface-card">
                    @forelse($users as $member)
                        @php
                            $isSelf = auth()->id() === $member->id;
                            $initials = collect(explode(' ', trim($member->name)))
                                ->filter()
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                        @endphp
                        <tr wire:key="member-{{ $member->id }}" class="hover:bg-surface transition">
                            <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3.5">
                                    @if($member->avatar)
                                        <img
                                            src="{{ $member->avatar }}"
                                            alt=""
                                            class="w-10 h-10 rounded-full object-cover border border-outline-variant"
                                        />
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-espresso text-on-espresso flex items-center justify-center font-display font-semibold text-xs shrink-0" aria-hidden="true">
                                            {{ $initials ?: 'U' }}
                                        </div>
                                    @endif

                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-on-surface text-[15px]">{{ $member->name }}</span>
                                            @if($isSelf)
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-container text-on-amber-container">
                                                    You
                                                </span>
                                            @endif
                                            @if($member->facebook_id)
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-messenger-container text-on-messenger-container">
                                                    FB Linked
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-on-surface-variant font-mono text-xs mt-0.5">{{ $member->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                @if($member->role === 'developer')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-messenger-container text-on-messenger-container">
                                        <span>Developer</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-container text-on-amber-container">
                                        <span>Administrator</span>
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-live-container text-on-live-container">
                                    <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-emerald-live"></span>
                                    <span>{{ ucfirst($member->status ?: 'Active') }}</span>
                                </span>
                            </td>

                            <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-right">
                                @if($isSelf)
                                    <span class="text-xs text-on-surface-variant italic">
                                        Owner / Current Session
                                    </span>
                                @elseif(auth()->user()?->role === 'admin')
                                    <button
                                        type="button"
                                        wire:click="removePerson({{ $member->id }})"
                                        aria-label="Remove {{ $member->name }}"
                                        class="inline-flex items-center justify-center min-h-[40px] rounded-xl border border-rose-alert/25 bg-rose-container hover:bg-rose-alert hover:text-white px-3.5 py-1.5 text-xs font-semibold text-on-rose-container transition cursor-pointer"
                                    >
                                        Remove
                                    </button>
                                @else
                                    <span class="text-xs text-on-surface-variant italic">View only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-on-surface-variant">
                                No team members found for this role filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Native <dialog> Modal for "+ Add Person" -->
    <dialog
        wire:ignore.self
        id="add-person-dialog"
        aria-labelledby="add-person-title"
        closedby="any"
        x-data
        x-effect="$wire.showAddModal ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
        @close="if ($wire.showAddModal) $wire.closeAddModal()"
        class="modern-dialog w-full max-w-md p-4"
    >
        <div class="bg-surface-card rounded-2xl border border-outline-variant shadow-2xl w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-outline-variant flex items-center justify-between bg-surface">
                <div>
                    <h1 id="add-person-title" class="font-display text-base font-semibold text-on-surface">Add Person to App Roles</h1>
                    <p class="text-xs text-on-surface-variant mt-0.5">
                        Authorize a team member to access the áscents FRAGRANCE dashboard.
                    </p>
                </div>
                <button
                    type="button"
                    command="close"
                    commandfor="add-person-dialog"
                    wire:click="closeAddModal"
                    aria-label="Close modal"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container text-lg leading-none cursor-pointer"
                >
                    &times;
                </button>
            </div>

            <form wire:submit="addPerson" aria-label="Add team member" class="p-6 space-y-4">
                <div>
                    <label for="member-name" class="block text-xs font-semibold text-on-surface mb-1.5">
                        Full Name <span aria-hidden="true" class="text-rose-alert">*</span>
                    </label>
                    <input
                        id="member-name"
                        type="text"
                        wire:model="name"
                        autocomplete="name"
                        enterkeyhint="next"
                        required
                        autofocus
                        placeholder="e.g., Camille Santos"
                        @error('name') aria-invalid="true" aria-describedby="member-name-error" @enderror
                        class="w-full min-h-[44px] rounded-xl border border-outline-variant bg-surface px-3.5 py-2 text-base sm:text-sm text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    />
                    @error('name') <p id="member-name-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="member-email" class="block text-xs font-semibold text-on-surface mb-1.5">
                        Facebook / Work Email Address <span aria-hidden="true" class="text-rose-alert">*</span>
                    </label>
                    <span id="member-email-help" class="block text-xs text-on-surface-variant mb-1.5">
                        Must match their Facebook email if signing in via Facebook OAuth.
                    </span>
                    <input
                        id="member-email"
                        type="email"
                        wire:model="email"
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                        required
                        aria-describedby="member-email-help @error('email') member-email-error @enderror"
                        @error('email') aria-invalid="true" @enderror
                        placeholder="camille@example.com"
                        class="w-full min-h-[44px] rounded-xl border border-outline-variant bg-surface px-3.5 py-2 text-base sm:text-sm text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    />
                    @error('email') <p id="member-email-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="member-role" class="block text-xs font-semibold text-on-surface mb-1.5">Role</label>
                    <select
                        id="member-role"
                        wire:model="role"
                        @error('role') aria-invalid="true" aria-describedby="member-role-error" @enderror
                        class="w-full min-h-[44px] rounded-xl border border-outline-variant bg-surface px-3.5 py-2 text-base sm:text-sm text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    >
                        <option value="admin">Administrator (Full Bot &amp; Team Access)</option>
                        <option value="developer">Developer (Webhook, Prompt &amp; Sandbox Access)</option>
                    </select>
                    @error('role') <p id="member-role-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="member-password" class="block text-xs font-semibold text-on-surface mb-1.5">
                        Temporary Password <span class="text-on-surface-variant font-normal">(Optional if using Facebook Login)</span>
                    </label>
                    <input
                        id="member-password"
                        type="password"
                        wire:model="password"
                        autocomplete="new-password"
                        enterkeyhint="done"
                        placeholder="Leave blank for Facebook OAuth-only login"
                        @error('password') aria-invalid="true" aria-describedby="member-password-error" @enderror
                        class="w-full min-h-[44px] rounded-xl border border-outline-variant bg-surface px-3.5 py-2 text-base sm:text-sm text-on-surface focus:bg-surface-card focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    />
                    @error('password') <p id="member-password-error" class="mt-1 text-xs text-rose-alert">{{ $message }}</p> @enderror
                </div>

                <div class="pt-3 border-t border-outline-variant flex items-center justify-end gap-2">
                    <button
                        type="button"
                        command="close"
                        commandfor="add-person-dialog"
                        wire:click="closeAddModal"
                        class="min-h-[44px] rounded-xl border border-outline-variant bg-surface-card px-4 py-2 text-sm font-medium text-on-surface hover:bg-surface-container cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="min-h-[44px] rounded-xl bg-primary hover:bg-primary-hover px-5 py-2 text-sm font-medium text-white shadow-2xs transition cursor-pointer"
                    >
                        Add Person
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
