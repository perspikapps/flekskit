<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make(
            $input,
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => $this->passwordRules(),
                'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
            ]
        )->validate();

        return DB::transaction(
            function () use ($input) {
                return tap(
                    User::create(
                        [
                            'name' => $input['name'],
                            'email' => $input['email'],
                            'password' => Hash::make($input['password']),
                        ]
                    ),
                    function (User $user): void {
                        $this->createTeam($user);
                        $this->assignSuperAdminIfFirstUser($user);
                    }
                );
            }
        );
    }

    /**
     * Create a personal team for the user.
     */
    protected function createTeam(User $user): void
    {
        $user->ownedTeams()->save(
            Team::forceCreate(
                [
                    'user_id' => $user->id,
                    'name' => explode(' ', $user->name, 2)[0]."'s Team",
                    'personal_team' => true,
                ]
            )
        );
    }

    /**
     * Assign the super-admin role to the user if no super-admin exists yet.
     *
     * This method is always called from within a DB transaction in `create()`.
     * The `sharedLock()` prevents a race condition where two concurrent first
     * registrations could each pass the `doesntExist()` check before either
     * transaction commits.
     */
    protected function assignSuperAdminIfFirstUser(User $user): void
    {
        $superAdminRoleName = config('filament-shield.super_admin.name', 'super-admin');

        $superAdminRole = Role::firstOrCreate(
            [
                'name' => $superAdminRoleName,
                'guard_name' => 'web',
            ]
        );

        $alreadyHasSuperAdmin = User::role($superAdminRoleName)->sharedLock()->exists();

        if (! $alreadyHasSuperAdmin) {
            $user->assignRole($superAdminRole);
        }
    }
}
