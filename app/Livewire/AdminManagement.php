<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class AdminManagement extends Component
{
    public string $activeTab = 'all';

    public bool $showAddModal = false;

    public string $name = '';

    public string $email = '';

    public string $role = 'admin';

    public string $password = '';

    public ?string $toastMessage = null;

    public ?string $errorMessage = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,developer'],
            'password' => ['nullable', 'string', 'min:6'],
        ];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['all', 'admin', 'developer'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function openAddModal(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $this->resetForm();
        $this->showAddModal = true;
    }

    public function closeAddModal(): void
    {
        $this->resetForm();
        $this->showAddModal = false;
    }

    public function addPerson(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $validated = $this->validate();

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'status' => 'active',
            'password' => ! empty($validated['password']) ? Hash::make($validated['password']) : null,
        ]);

        $this->closeAddModal();
        $roleLabel = $user->role === 'developer' ? 'Developer' : 'Administrator';
        $this->toastMessage = "{$user->name} ({$user->email}) has been added as {$roleLabel} and can now sign in.";
    }

    public function removePerson(int $userId): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $this->errorMessage = null;

        if (Auth::id() === $userId) {
            $this->errorMessage = 'You cannot remove your own currently signed-in administrator account.';

            return;
        }

        $user = User::findOrFail($userId);
        $removedName = $user->name;
        $user->delete();

        $this->toastMessage = "{$removedName} has been removed from App Roles.";
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->email = '';
        $this->role = 'admin';
        $this->password = '';
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function render()
    {
        $allUsers = User::orderBy('id')->get();

        $filteredUsers = match ($this->activeTab) {
            'admin' => $allUsers->where('role', 'admin')->values(),
            'developer' => $allUsers->where('role', 'developer')->values(),
            default => $allUsers,
        };

        return view('livewire.admin-management', [
            'users' => $filteredUsers,
            'totalCount' => $allUsers->count(),
            'adminCount' => $allUsers->where('role', 'admin')->count(),
            'developerCount' => $allUsers->where('role', 'developer')->count(),
        ]);
    }
}

