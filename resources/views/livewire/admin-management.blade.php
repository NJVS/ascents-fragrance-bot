<div class="space-y-6">
    <!-- Persistent Popover API Toast Notification Region -->
    <div role="region" aria-label="Notifications">
        @if($toastMessage)
            <div
                id="admin-role-toast"
                popover="manual"
                x-data
                x-init="$el.showPopover?.(); window.announceStatusMessage?.(@js($toastMessage))"
                class="toast-popover rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-900 flex items-center justify-between gap-3 shadow-lg"
                role="status"
            >
                <div class="flex items-center gap-2.5">
                    <svg aria-hidden="true" class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
                    class="text-emerald-700 hover:text-emerald-950 px-1 cursor-pointer"
                >
                    &times;
                </button>
            </div>
        @endif
    </div>

    @if($errorMessage)
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-medium text-rose-800 flex items-center justify-between" role="alert">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" aria-label="Dismiss error" class="text-rose-700 hover:text-rose-950 px-1 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Meta Developer Portal Style "App Roles" Card -->
    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-sm overflow-hidden">
        <!-- Top Header & "+ Add Person" Action Button -->
        <div class="px-6 pt-6 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-lg font-bold text-stone-900 tracking-tight">App Roles &mdash; Roles for áscents FRAGRANCE</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#1877F2] ring-1 ring-[#1877F2]/20">
                        Meta Business Suite Access
                    </span>
                </div>
                <p class="text-xs text-stone-500 mt-1">
                    Only people listed in App Roles are authorized to sign in via email/password or <strong>Continue with Facebook</strong> OAuth.
                </p>
            </div>

            @if(auth()->user()?->role === 'admin')
                <button
                    type="button"
                    wire:click="openAddModal"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] px-4 py-2.5 min-h-10 text-xs font-semibold text-white shadow-xs transition cursor-pointer shrink-0"
                >
                    <span aria-hidden="true" class="text-sm leading-none font-bold">+</span>
                    <span>Add Person</span>
                </button>
            @endif
        </div>

        <!-- Accessible Tab Bar Header (tablist / tab / aria-selected) -->
        <div
            focusgroup="tablist nomemory"
            role="tablist"
            aria-label="Filter team roles"
            class="px-6 border-b border-stone-200 flex items-center gap-6 text-xs font-semibold overflow-x-auto custom-scroller"
        >
            <button
                type="button"
                role="tab"
                id="tab-all-roles"
                aria-selected="{{ $activeTab === 'all' ? 'true' : 'false' }}"
                @if($activeTab === 'all') focusgroupstart @endif
                wire:click="setTab('all')"
                class="flex-none pb-3 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'all' ? 'text-[#1877F2]' : 'text-stone-500 hover:text-stone-800' }}"
            >
                <span>All roles</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $activeTab === 'all' ? 'bg-blue-50 text-[#1877F2]' : 'bg-stone-100 text-stone-600' }}">{{ $totalCount }}</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-admin-roles"
                aria-selected="{{ $activeTab === 'admin' ? 'true' : 'false' }}"
                @if($activeTab === 'admin') focusgroupstart @endif
                wire:click="setTab('admin')"
                class="flex-none pb-3 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'admin' ? 'text-[#1877F2]' : 'text-stone-500 hover:text-stone-800' }}"
            >
                <span>Administrators</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $activeTab === 'admin' ? 'bg-blue-50 text-[#1877F2]' : 'bg-stone-100 text-stone-600' }}">{{ $adminCount }}</span>
            </button>

            <button
                type="button"
                role="tab"
                id="tab-developer-roles"
                aria-selected="{{ $activeTab === 'developer' ? 'true' : 'false' }}"
                @if($activeTab === 'developer') focusgroupstart @endif
                wire:click="setTab('developer')"
                class="flex-none pb-3 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'developer' ? 'text-[#1877F2]' : 'text-stone-500 hover:text-stone-800' }}"
            >
                <span>Developers</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $activeTab === 'developer' ? 'bg-blue-50 text-[#1877F2]' : 'bg-stone-100 text-stone-600' }}">{{ $developerCount }}</span>
            </button>
        </div>

        <!-- Roles Table -->
        <div
            role="tabpanel"
            aria-labelledby="{{ $activeTab === 'admin' ? 'tab-admin-roles' : ($activeTab === 'developer' ? 'tab-developer-roles' : 'tab-all-roles') }}"
            class="overflow-x-auto custom-scroller"
        >
            <table class="min-w-full divide-y divide-stone-200 text-left text-xs">
                <caption class="visually-hidden">Authorized administrators and developers</caption>
                <thead class="bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th scope="col" class="px-6 py-3.5">Name &amp; Account</th>
                        <th scope="col" class="px-6 py-3.5">Role</th>
                        <th scope="col" class="px-6 py-3.5">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @forelse($users as $member)
                        @php
                            $isSelf = auth()->id() === $member->id;
                            $initials = collect(explode(' ', trim($member->name)))
                                ->filter()
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                        @endphp
                        <tr wire:key="member-{{ $member->id }}" class="hover:bg-stone-50/60 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3.5">
                                    @if($member->avatar)
                                        <img
                                            src="{{ $member->avatar }}"
                                            alt=""
                                            class="w-9 h-9 rounded-full object-cover ring-1 ring-stone-200"
                                        />
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-stone-900 text-amber-400 flex items-center justify-center font-semibold text-xs ring-1 ring-stone-200" aria-hidden="true">
                                            {{ $initials ?: 'U' }}
                                        </div>
                                    @endif

                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-stone-900 text-sm">{{ $member->name }}</span>
                                            @if($isSelf)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                    You
                                                </span>
                                            @endif
                                            @if($member->facebook_id)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-blue-50 text-[#1877F2]">
                                                    FB Linked
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-stone-500 font-mono text-[11px] mt-0.5">{{ $member->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($member->role === 'developer')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20">
                                        <span aria-hidden="true">💻</span>
                                        <span>Developer</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-900 ring-1 ring-amber-600/20">
                                        <span aria-hidden="true">🛡️</span>
                                        <span>Administrator</span>
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">
                                    <span aria-hidden="true" class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ ucfirst($member->status ?: 'Active') }}</span>
                                </span>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($isSelf)
                                    <span class="text-[11px] text-stone-400 italic">
                                        Owner / Current Session
                                    </span>
                                @elseif(auth()->user()?->role === 'admin')
                                    <button
                                        type="button"
                                        wire:click="removePerson({{ $member->id }})"
                                        aria-label="Remove {{ $member->name }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-100 px-3 py-1.5 min-h-8 text-xs font-medium text-rose-700 transition cursor-pointer"
                                    >
                                        Remove
                                    </button>
                                @else
                                    <span class="text-[11px] text-stone-400 italic">View only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-stone-500">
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
        <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between bg-stone-50">
                <div>
                    <h1 id="add-person-title" class="text-sm font-bold text-stone-900">Add Person to App Roles</h1>
                    <p class="text-[11px] text-stone-500 mt-0.5">
                        Authorize a team member to access the áscents FRAGRANCE dashboard.
                    </p>
                </div>
                <button
                    type="button"
                    command="close"
                    commandfor="add-person-dialog"
                    wire:click="closeAddModal"
                    aria-label="Close modal"
                    class="text-stone-500 hover:text-stone-800 text-lg leading-none px-1.5 py-1 cursor-pointer"
                >
                    &times;
                </button>
            </div>

            <form wire:submit="addPerson" aria-label="Add team member" class="p-6 space-y-4">
                <div>
                    <label for="member-name" class="block text-xs font-semibold text-stone-700 mb-1">
                        Full Name <span aria-hidden="true" class="text-rose-600">*</span>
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
                        class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-base sm:text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                    />
                    @error('name') <p id="member-name-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="member-email" class="block text-xs font-semibold text-stone-700 mb-1">
                        Facebook / Work Email Address <span aria-hidden="true" class="text-rose-600">*</span>
                    </label>
                    <span id="member-email-help" class="block text-[11px] text-stone-500 mb-1.5">
                        Must match their Facebook email if they sign in via "Continue with Facebook".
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
                        class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-base sm:text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                    />
                    @error('email') <p id="member-email-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="member-role" class="block text-xs font-semibold text-stone-700 mb-1">Role</label>
                    <select
                        id="member-role"
                        wire:model="role"
                        @error('role') aria-invalid="true" aria-describedby="member-role-error" @enderror
                        class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-base sm:text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                    >
                        <option value="admin">🛡️ Administrator (Full Bot &amp; Team Access)</option>
                        <option value="developer">💻 Developer (Webhook, Prompt &amp; Sandbox Access)</option>
                    </select>
                    @error('role') <p id="member-role-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="member-password" class="block text-xs font-semibold text-stone-700 mb-1">
                        Temporary Password <span class="text-stone-400 font-normal">(Optional if using Facebook Login)</span>
                    </label>
                    <input
                        id="member-password"
                        type="password"
                        wire:model="password"
                        autocomplete="new-password"
                        enterkeyhint="done"
                        placeholder="Leave blank for Facebook OAuth-only login"
                        @error('password') aria-invalid="true" aria-describedby="member-password-error" @enderror
                        class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-base sm:text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                    />
                    @error('password') <p id="member-password-error" class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-3 border-t border-stone-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        command="close"
                        commandfor="add-person-dialog"
                        wire:click="closeAddModal"
                        class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50 cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="rounded-xl bg-[#1877F2] hover:bg-[#166FE5] px-5 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer"
                    >
                        Add Person
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
