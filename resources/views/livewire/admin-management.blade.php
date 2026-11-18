<div class="space-y-6">
    <!-- Toast Notification -->
    @if($toastMessage)
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 5000)"
            class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-900 flex items-center justify-between shadow-xs"
            role="status"
        >
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ $toastMessage }}</span>
            </div>
            <button type="button" wire:click="$set('toastMessage', null)" class="text-emerald-700 hover:text-emerald-950 cursor-pointer">&times;</button>
        </div>
    @endif

    @if($errorMessage)
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-medium text-rose-800 flex items-center justify-between" role="alert">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-700 hover:text-rose-950 cursor-pointer">&times;</button>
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

            <button
                type="button"
                wire:click="openAddModal"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] px-4 py-2.5 text-xs font-semibold text-white shadow-xs focus:outline-none focus:ring-2 focus:ring-[#1877F2] focus:ring-offset-2 transition cursor-pointer shrink-0"
            >
                <span class="text-sm leading-none font-bold">+</span>
                <span>Add Person</span>
            </button>
        </div>

        <!-- Meta Developer Portal Tab Bar Header -->
        <div class="px-6 border-b border-stone-200 flex items-center gap-6 text-xs font-semibold">
            <button
                type="button"
                wire:click="setTab('all')"
                class="pb-3 border-b-2 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'all' ? 'border-[#1877F2] text-[#1877F2]' : 'border-transparent text-stone-500 hover:text-stone-800' }}"
            >
                <span>All roles</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $activeTab === 'all' ? 'bg-blue-50 text-[#1877F2]' : 'bg-stone-100 text-stone-600' }}">{{ $totalCount }}</span>
            </button>

            <button
                type="button"
                wire:click="setTab('admin')"
                class="pb-3 border-b-2 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'admin' ? 'border-[#1877F2] text-[#1877F2]' : 'border-transparent text-stone-500 hover:text-stone-800' }}"
            >
                <span>Administrators</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $activeTab === 'admin' ? 'bg-blue-50 text-[#1877F2]' : 'bg-stone-100 text-stone-600' }}">{{ $adminCount }}</span>
            </button>

            <button
                type="button"
                wire:click="setTab('developer')"
                class="pb-3 border-b-2 transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'developer' ? 'border-[#1877F2] text-[#1877F2]' : 'border-transparent text-stone-500 hover:text-stone-800' }}"
            >
                <span>Developers</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $activeTab === 'developer' ? 'bg-blue-50 text-[#1877F2]' : 'bg-stone-100 text-stone-600' }}">{{ $developerCount }}</span>
            </button>
        </div>

        <!-- Roles Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 text-left text-xs">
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
                            <!-- Name & Avatar -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3.5">
                                    @if($member->avatar)
                                        <img
                                            src="{{ $member->avatar }}"
                                            alt="{{ $member->name }}"
                                            class="w-9 h-9 rounded-full object-cover ring-1 ring-stone-200"
                                        />
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-stone-900 text-amber-400 flex items-center justify-center font-semibold text-xs ring-1 ring-stone-200">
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

                            <!-- Role Badge -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($member->role === 'developer')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20">
                                        <span>💻</span>
                                        <span>Developer</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-900 ring-1 ring-amber-600/20">
                                        <span>🛡️</span>
                                        <span>Administrator</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ ucfirst($member->status ?: 'Active') }}</span>
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($isSelf)
                                    <span class="text-[11px] text-stone-400 italic" title="You cannot remove your own active session">
                                        Owner / Current Session
                                    </span>
                                @else
                                    <button
                                        type="button"
                                        wire:click="removePerson({{ $member->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-100 px-3 py-1.5 text-xs font-medium text-rose-700 transition cursor-pointer"
                                    >
                                        Remove
                                    </button>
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

    <!-- "+ Add Person" Modal -->
    @if($showAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between bg-stone-50">
                    <div>
                        <h3 class="text-sm font-bold text-stone-900">Add Person to App Roles</h3>
                        <p class="text-[11px] text-stone-500 mt-0.5">
                            Authorize a team member to access the áscents FRAGRANCE dashboard.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeAddModal"
                        class="text-stone-400 hover:text-stone-700 text-lg leading-none cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <form wire:submit="addPerson" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Full Name</label>
                        <input
                            type="text"
                            wire:model="name"
                            placeholder="e.g., Camille Santos"
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                        />
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Facebook / Work Email Address</label>
                        <input
                            type="email"
                            wire:model="email"
                            placeholder="camille@example.com"
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                        />
                        <p class="mt-1 text-[11px] text-stone-500">
                            Must match their Facebook email if they sign in via "Continue with Facebook".
                        </p>
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Role</label>
                        <select
                            wire:model="role"
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                        >
                            <option value="admin">🛡️ Administrator (Full Bot &amp; Team Access)</option>
                            <option value="developer">💻 Developer (Webhook, Prompt &amp; Sandbox Access)</option>
                        </select>
                        @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">
                            Temporary Password <span class="text-stone-400 font-normal">(Optional if using Facebook Login)</span>
                        </label>
                        <input
                            type="password"
                            wire:model="password"
                            placeholder="Leave blank for Facebook OAuth-only login"
                            class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs text-stone-900 focus:border-[#1877F2] focus:outline-none focus:ring-2 focus:ring-[#1877F2]/20"
                        />
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-stone-100 flex items-center justify-end gap-2">
                        <button
                            type="button"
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
        </div>
    @endif
</div>

