<?php

namespace Modules\Adikt\Policies;

use App\Models\User;
use Modules\Adikt\Models\Token;

/**
 * Token Policy
 *
 * @package Modules\Adikt\Policies
 * @description Authorization policy for Token model
 */
class TokenPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Token $token): bool
    {
        return $user->currentTeam && $user->currentTeam->id === $token->team_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Token $token): bool
    {
        return $user->currentTeam && $user->currentTeam->id === $token->team_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Token $token): bool
    {
        return $user->currentTeam && $user->currentTeam->id === $token->team_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Token $token): bool
    {
        return $user->currentTeam && $user->currentTeam->id === $token->team_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Token $token): bool
    {
        return $user->currentTeam && $user->currentTeam->id === $token->team_id;
    }
}
