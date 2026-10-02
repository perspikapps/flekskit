<?php

namespace Perspikapps\LaravelFlyio\Policies;

use Illuminate\Database\Eloquent\Model;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Perspikapps\LaravelFlyio\Traits\HasGlobalAdminAuthorization;

/**
 * Global admins manage every account; an owner manages its own accounts.
 *
 * A user "owns" an owner model when it is that model, or when the owner is a
 * team (any model with `user_id`, e.g. Jetstream teams) the user owns.
 * Platform accounts are admin-only.
 */
class FlyAccountPolicy
{
    use HasGlobalAdminAuthorization;

    public function viewAny(Model $user): bool
    {
        return $this->isGlobalAdmin($user);
    }

    public function view(Model $user, FlyAccount $account): bool
    {
        return $this->manage($user, $account);
    }

    public function update(Model $user, FlyAccount $account): bool
    {
        return $this->manage($user, $account);
    }

    public function delete(Model $user, FlyAccount $account): bool
    {
        return $this->manage($user, $account);
    }

    /**
     * Whether the user may connect / manage accounts owned by the given owner.
     */
    public function manageFor(Model $user, ?Model $owner): bool
    {
        if ($this->isGlobalAdmin($user)) {
            return true;
        }

        return $owner !== null && ($owner->is($user) || (int) $owner->getAttribute('user_id') === (int) $user->getKey());
    }

    protected function manage(Model $user, FlyAccount $account): bool
    {
        return $this->isGlobalAdmin($user) || (! $account->isPlatform() && $this->manageFor($user, $account->owner));
    }
}
