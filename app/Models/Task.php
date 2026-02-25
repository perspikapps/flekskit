<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Task Model
 *
 * Represents a task within the application that can be assigned to users and teams.
 * This model follows the SOLID principles by maintaining single responsibility
 * and depending on abstractions (relationships) rather than concrete implementations.
 *
 * @description Task model for managing tasks with user and team assignments
 *
 * @property int $id
 * @property string $name The name/title of the task
 * @property string|null $description Detailed description of the task
 * @property int|null $team_id The ID of the team this task belongs to
 * @property int|null $user_id The ID of the user assigned to this task
 * @property int|null $taskable_id Polymorphic ID for extended task models
 * @property string|null $taskable_type Polymorphic type for extended task models
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Team|null $team
 * @property-read \App\Models\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Model|null $taskable
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereTeamId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereUserId($value)
 * @method static \Database\Factories\TaskFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task forTeam(int $teamId)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task forUser(int $userId)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task unassigned()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task accessibleToUser(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task forUserTeams(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereTaskableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Task whereTaskableType($value)
 *
 * @mixin \Eloquent
 */
class Task extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * Following the principle of explicit over implicit, we define exactly
     * which attributes can be mass assigned to prevent security vulnerabilities.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'team_id',
        'user_id',
        'taskable_id',
        'taskable_type',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the taskable model (polymorphic relationship).
     *
     * This allows the base task to be extended by specific implementations
     * like Skedulr tasks, maintaining the Single Responsibility Principle.
     */
    public function taskable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the team that owns the task.
     *
     * This relationship allows a task to belong to a team, following the
     * Dependency Inversion Principle by depending on the abstraction (relationship)
     * rather than concrete team implementation details.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Team, \App\Models\Task>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the user that is assigned to the task.
     *
     * This relationship allows a task to be assigned to a specific user,
     * maintaining loose coupling between Task and User models.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\User, \App\Models\Task>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include tasks for a specific team.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeForTeam($query, Team $team)
    {
        return $query->where('team_id', $team->id);
    }

    /**
     * Scope a query to only include tasks for a specific user.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeForUser($query, User $user)
    {
        return $query->where('user_id', $user->id);
    }

    /**
     * Scope a query to only include unassigned tasks.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeUnassigned($query)
    {
        return $query->whereNull('user_id');
    }

    /**
     * Scope a query to only include tasks for a specific user teams
     *
     * Users can see:
     * - Tasks assigned directly to them
     * - Tasks from ANY team they belong to
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @param  \App\Models\User|null  $user
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeForUserTeams($query, User $user)
    {
        return $query->whereHas('team', function ($query) use ($user) {
            $query->whereHas('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            });
        });
    }

    /**
     * Scope a query to only include tasks accessible to a user.
     *
     * Users can see:
     * - Tasks assigned directly to them (user_id = user.id)
     * - Tasks from ANY team they belong to
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @param  \App\Models\User|null  $user
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeAccessibleToUser($query, User $user)
    {
        return $query->where(function ($query) use ($user) {
            // Tasks assigned directly to the user
            $query->where('user_id', $user->id)
                // OR tasks from teams the user belongs to
                ->orWhereHas('team', function ($query) use ($user) {
                    $query->whereHas('users', function ($query) use ($user) {
                        $query->where('users.id', $user->id);
                    });
                });
        });
    }
}
