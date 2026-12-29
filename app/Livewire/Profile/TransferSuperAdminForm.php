<?php

namespace App\Livewire\Profile;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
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
        $this->validateOnly(
            'selectedUserId', [
                'selectedUserId' => ['required', 'integer', 'exists:users,id', 'not_in:'.Auth::id()],
            ]
        );

        $this->confirmingTransfer = true;
    }

    /**
     * Execute the superadmin role transfer.
     */
    public function transfer(): void
    {
        $this->validate(
            [
                'selectedUserId' => ['required', 'integer', 'exists:users,id', 'not_in:'.Auth::id()],
            ]
        );

        /**
         * @var User $currentUser
         */
        $currentUser = Auth::user();

        $superAdminRoleName = config('filament-shield.super_admin.name', 'super-admin');

        if (! $currentUser->hasRole($superAdminRoleName)) {
            throw ValidationException::withMessages(
                [
                    'selectedUserId' => [__('You are not the super admin.')],
                ]
            );
        }

        $newSuperAdmin = User::findOrFail($this->selectedUserId);

        $superAdminRole = Role::findByName($superAdminRoleName, 'web');

        DB::transaction(
            function () use ($currentUser, $newSuperAdmin, $superAdminRole) {
                $newSuperAdmin->assignRole($superAdminRole);
                $currentUser->removeRole($superAdminRole);
                $newSuperAdmin->forceFill(['is_admin' => true])->save();
                $currentUser->forceFill(['is_admin' => false])->save();
            }
        );

        $this->confirmingTransfer = false;
        $this->selectedUserId = null;

        $this->dispatch('super-admin-transferred');
    }

    public function render(): View
    {
        $users = User::where('id', '!=', Auth::id())->orderBy('name')->get();

        return view('livewire.profile.transfer-super-admin-form', ['users' => $users]);
    }
}
