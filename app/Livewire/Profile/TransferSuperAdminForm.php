<?php

namespace App\Livewire\Profile;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Livewire component that allows the super-admin to transfer ownership to another user.
 *
 * Once the transfer is complete the current user loses the super-admin role and the
 * selected user gains it.
 */
class TransferSuperAdminForm extends Component
{
    public ?int $selectedUserId = null;

    public bool $confirmingTransfer = false;

    /**
     * Validate the selection and open the confirmation modal.
     */
    public function confirmTransfer(): void
    {
        $this->validateOnly('selectedUserId', [
            'selectedUserId' => ['required', 'integer', 'exists:users,id'],
        ]);

        $this->confirmingTransfer = true;
    }

    /**
     * Execute the superadmin role transfer.
     */
    public function transfer(): void
    {
        $this->validate([
            'selectedUserId' => ['required', 'integer', 'exists:users,id'],
        ]);

        /** @var User $currentUser */
        $currentUser = Auth::user();

        $superAdminRoleName = config('filament-shield.super_admin.name', 'super-admin');

        $newSuperAdmin = User::findOrFail($this->selectedUserId);

        $superAdminRole = Role::where('name', $superAdminRoleName)->firstOrFail();

        $newSuperAdmin->assignRole($superAdminRole);
        $currentUser->removeRole($superAdminRole);

        $this->confirmingTransfer = false;
        $this->selectedUserId = null;

        $this->dispatch('super-admin-transferred');
    }

    public function render(): \Illuminate\View\View
    {
        $users = User::where('id', '!=', Auth::id())->orderBy('name')->get();

        return view('livewire.profile.transfer-super-admin-form', ['users' => $users]);
    }
}
