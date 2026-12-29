<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TeamPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_admin || $user->can('ViewAny:Team');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Team $team): bool
    {
        return $user->is_admin || $user->can('View:Team');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->is_admin || $user->can('Create:Team');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Team $team): bool
    {
        return $user->is_admin || $user->ownsTeam($team) || $user->can('Update:Team');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Team $team): bool
    {
        return $user->is_admin || $user->ownsTeam($team) || $user->can('Delete:Team');
    }

    /**
     * Whoever can update a team manages its members.
     */
    public function addTeamMember(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    public function updateTeamMember(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    public function removeTeamMember(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->is_admin || $user->can('DeleteAny:Team');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Team $team): bool
    {
        return $user->is_admin || $user->can('ForceDelete:Team');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->is_admin || $user->can('ForceDeleteAny:Team');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Team $team): bool
    {
        return $user->is_admin || $user->can('Restore:Team');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->is_admin || $user->can('RestoreAny:Team');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Team $team): bool
    {
        return $user->is_admin || $user->can('Replicate:Team');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->is_admin || $user->can('Reorder:Team');
    }
}
