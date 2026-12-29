<?php

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use Spatie\Permission\PermissionRegistrar;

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
            $input, [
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
                    ), function (User $user) {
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
     * Only runs when `filament-shield.super_admin.assign_to_first_user` is on
     * (on by default; in production only for the instance's very first account).
     * Called inside the transaction in `create()`: locking the role row serializes concurrent first
     * registrations, so only one of them can become super-admin. Existence is
     * checked across all teams, and the role is granted in the user's personal
     * team context (Spatie Permission teams mode requires one).
     */
    protected function assignSuperAdminIfFirstUser(User $user): void
    {
        if (! config('filament-shield.super_admin.assign_to_first_user')) {
            return;
        }

        $superAdminRole = Role::firstOrCreate(
            [
                'name' => config('filament-shield.super_admin.name', 'super-admin'),
                'guard_name' => 'web',
            ]
        );

        Role::whereKey($superAdminRole->getKey())->lockForUpdate()->first();

        $alreadyHasSuperAdmin = DB::table(config('permission.table_names.model_has_roles'))
            ->where(app(PermissionRegistrar::class)->pivotRole, $superAdminRole->getKey())
            ->where('model_type', $user->getMorphClass()) // teams can hold roles too
            ->exists();

        // Production: only the instance's very first account can claim root.
        if (app()->isProduction() && User::count() > 1) {
            return;
        }

        if ($alreadyHasSuperAdmin) {
            return;
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($user->personalTeam()->getKey());

        try {
            $user->assignRole($superAdminRole);
            $user->forceFill(['is_admin' => true])->save(); // opens /admin
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }
}
