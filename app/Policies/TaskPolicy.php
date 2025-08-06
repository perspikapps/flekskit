<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaskPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     *
     * All authenticated users can view tasks (filtered by TaskResource::getEloquentQuery())
     */
    public function viewAny(User $user): bool
    {
        // Allow all authenticated users to view tasks
        // The actual filtering is handled by TaskResource::getEloquentQuery()
        return true;
    }

    /**
     * Determine whether the user can view the model.
     *
     * Users can view a task if:
     * - It's assigned to them
     * - It belongs to a team they're part of
     */
    public function view(User $user, Task $task): bool
    {
        // Check if user can view this specific task
        return $task->user_id === $user->id || // Task assigned to user
            $task->team?->users()->where('users.id', $user->id)->exists(); // User is in task's team
    }

    /**
     * Determine whether the user can create models.
     *
     * All authenticated users can create tasks
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     *
     * Users can update a task if:
     * - It's assigned to them
     * - It belongs to a team they're part of
     * - They have explicit update permission
     */
    public function update(User $user, Task $task): bool
    {
        // Allow update if task is assigned to user or they're in the task's team
        if (
            $task->user_id === $user->id ||
            $task->team?->users()->where('users.id', $user->id)->exists()
        ) {
            return true;
        }

        // Fallback to permission-based check for admin users
        return $user->can('update_task');
    }

    /**
     * Determine whether the user can delete the model.
     *
     * Users can delete a task if:
     * - It's assigned to them
     * - It belongs to a team they're part of
     * - They have explicit delete permission
     */
    public function delete(User $user, Task $task): bool
    {
        // Allow delete if task is assigned to user or they're in the task's team
        if (
            $task->user_id === $user->id ||
            $task->team?->users()->where('users.id', $user->id)->exists()
        ) {
            return true;
        }

        // Fallback to permission-based check for admin users
        return $user->can('delete_task');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_task');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Task $task): bool
    {
        return $user->can('force_delete_task');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_task');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Task $task): bool
    {
        return $user->can('restore_task');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_task');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Task $task): bool
    {
        return $user->can('replicate_task');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_task');
    }
}
