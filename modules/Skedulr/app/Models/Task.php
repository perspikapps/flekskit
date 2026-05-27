<?php

/**
 * @description Enhanced Task model with advanced scheduling, dependencies, and calendar integration
 *
 * @author GitHub Copilot
 *
 * @version 1.0.0
 */

namespace Modules\Skedulr\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Task
 *
 * Represents an enhanced task with scheduling, dependencies, and calendar integration capabilities.
 * Uses polymorphic relationships to extend the base Task model with advanced features for the Skedulr module.
 *
 * @property int $id
 * @property string $title Task title (different from base Task's 'name' to avoid conflicts)
 * @property string|null $notes Additional notes for the task
 * @property int $owner_id
 * @property int|null $assigned_to
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property Carbon|null $min_start_date
 * @property Carbon|null $max_start_date
 * @property Carbon|null $min_end_date
 * @property Carbon|null $max_end_date
 * @property int|null $estimated_duration_minutes
 * @property int|null $depends_on_task_id
 * @property string $task_type
 * @property string $status
 * @property string $priority
 * @property string|null $category
 * @property array|null $tags
 * @property int $progress_percentage
 * @property Carbon|null $completed_at
 * @property array|null $recurrence_rules
 * @property Carbon|null $recurrence_end
 * @property string|null $ics_uid
 * @property Carbon|null $last_email_sent
 * @property array|null $email_participants
 * @property array|null $metadata
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $owner
 * @property-read User|null $assignedUser
 * @property-read Task|null $dependsOnTask
 * @property-read Task[]|Collection $dependentTasks
 * @property-read \App\Models\Task|null $baseTask
 *
 * @mixin \Eloquent
 */
class Task extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skedulr_tasks';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'notes',
        'owner_id',
        'assigned_to',
        'start_date',
        'end_date',
        'min_start_date',
        'max_start_date',
        'min_end_date',
        'max_end_date',
        'estimated_duration_minutes',
        'depends_on_task_id',
        'task_type',
        'status',
        'priority',
        'category',
        'tags',
        'progress_percentage',
        'completed_at',
        'recurrence_rules',
        'recurrence_end',
        'ics_uid',
        'last_email_sent',
        'email_participants',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'min_start_date' => 'datetime',
        'max_start_date' => 'datetime',
        'min_end_date' => 'datetime',
        'max_end_date' => 'datetime',
        'completed_at' => 'datetime',
        'recurrence_end' => 'datetime',
        'last_email_sent' => 'datetime',
        'tags' => 'array',
        'recurrence_rules' => 'array',
        'email_participants' => 'array',
        'metadata' => 'array',
        'progress_percentage' => 'integer',
        'estimated_duration_minutes' => 'integer',
    ];

    /**
     * Task type constants
     */
    public const TASK_TYPE_NORMAL = 'normal';

    public const TASK_TYPE_START_POINT = 'start_point';

    public const TASK_TYPE_END_POINT = 'end_point';

    public const TASK_TYPE_MILESTONE = 'milestone';

    public const TASK_TYPE_RECURRING = 'recurring';

    /**
     * Task status constants
     */
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUSED = 'refused';

    public const STATUS_ON_HOLD = 'on_hold';

    /**
     * Priority constants
     */
    public const PRIORITY_LOW = 'low';

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_URGENT = 'urgent';

    /**
     * Get the base task record (polymorphic relationship).
     *
     * This relationship links this extended task to the base Task model
     * using polymorphic relationships instead of STI.
     *
     * @return MorphOne<\App\Models\Task>
     */
    public function baseTask(): MorphOne
    {
        return $this->morphOne(\App\Models\Task::class, 'taskable')->chaperone();
    }

    /**
     * Get the description from the base Task model.
     */
    public function getDescriptionAttribute(): ?string
    {
        return $this->baseTask?->description;
    }

    /**
     * Get the task owner.
     *
     * @return BelongsTo<User, Task>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the assigned user.
     *
     * @return BelongsTo<User, Task>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the task this task depends on.
     *
     * @return BelongsTo<Task, Task>
     */
    public function dependsOnTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'depends_on_task_id');
    }

    /**
     * Get tasks that depend on this task.
     *
     * @return HasMany<Task>
     */
    public function dependentTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'depends_on_task_id');
    }

    /**
     * Get task dependencies (many-to-many with additional pivot data).
     *
     * @return HasMany<TaskDependency>
     */
    public function dependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'task_id');
    }

    /**
     * Get tasks that this task depends on (predecessors).
     *
     * @return HasMany<TaskDependency>
     */
    public function predecessorDependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'task_id');
    }

    /**
     * Get tasks that depend on this task (successors).
     *
     * @return HasMany<TaskDependency>
     */
    public function successorDependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'depends_on_task_id');
    }

    /**
     * Get task constraints.
     *
     * @return HasMany<TaskConstraint>
     */
    public function constraints(): HasMany
    {
        return $this->hasMany(TaskConstraint::class);
    }

    /**
     * Get active constraints only.
     *
     * @return HasMany<TaskConstraint>
     */
    public function activeConstraints(): HasMany
    {
        return $this->hasMany(TaskConstraint::class)->where('is_active', true);
    }

    /**
     * Check if the task is overdue.
     */
    public function isOverdue(): bool
    {
        if (! $this->end_date || $this->isCompleted()) {
            return false;
        }

        return $this->end_date->isPast();
    }

    /**
     * Check if the task is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if the task can be started based on dependencies.
     */
    public function canStart(): bool
    {
        if (! $this->depends_on_task_id) {
            return true;
        }

        return $this->dependsOnTask?->isCompleted() ?? false;
    }

    /**
     * Get task duration in hours.
     *
     * @return Attribute<float|null, never>
     */
    protected function durationHours(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->estimated_duration_minutes ? $this->estimated_duration_minutes / 60 : null,
        );
    }

    /**
     * Get the task's color based on priority and status.
     */
    public function getColorAttribute(): string
    {
        if ($this->isCompleted()) {
            return '#10B981'; // Green
        }

        if ($this->isOverdue()) {
            return '#EF4444'; // Red
        }

        return match ($this->priority) {
            self::PRIORITY_URGENT => '#DC2626', // Dark red
            self::PRIORITY_HIGH => '#F59E0B',   // Orange
            self::PRIORITY_NORMAL => '#3B82F6', // Blue
            self::PRIORITY_LOW => '#6B7280',    // Gray
            default => '#3B82F6',
        };
    }

    /**
     * Generate a unique ICS UID for calendar integration.
     */
    public function generateIcsUid(): string
    {
        if ($this->ics_uid) {
            return $this->ics_uid;
        }

        $uid = 'task-'.$this->id.'-'.time().'@'.config('app.url');
        $this->update(['ics_uid' => $uid]);

        return $uid;
    }

    /**
     * Track a mailbox response for one of the task participants.
     */
    public function recordParticipantResponse(string $email, string $status, array $attributes = []): void
    {
        $normalizedEmail = strtolower(trim($email));
        $metadata = $this->metadata ?? [];
        $responses = $metadata['participant_responses'] ?? [];

        $responses[$normalizedEmail] = array_filter([
            'email' => $normalizedEmail,
            'status' => $status,
            'received_at' => $attributes['received_at'] ?? now()->toIso8601String(),
            'method' => $attributes['method'] ?? null,
            'summary' => $attributes['summary'] ?? null,
        ], fn ($value) => $value !== null);

        $metadata['participant_responses'] = $responses;
        $metadata['latest_participant_response'] = $responses[$normalizedEmail];

        $updates = ['metadata' => $metadata];

        if ($this->shouldSyncStatusFromParticipant($normalizedEmail)) {
            $updates['status'] = $status;
        }

        $this->update($updates);
    }

    /**
     * Determine whether a participant response should update the task status.
     */
    protected function shouldSyncStatusFromParticipant(string $email): bool
    {
        if ($this->assignedUser && strtolower($this->assignedUser->email) === $email) {
            return true;
        }

        $participants = array_values(array_filter(array_map(
            static fn (string $participant): string => strtolower(trim($participant)),
            $this->email_participants ?? [],
        )));

        if ($participants === []) {
            return true;
        }

        return count($participants) === 1 && $participants[0] === $email;
    }

    /**
     * Get available task types.
     *
     * @return array<string, string>
     */
    public static function getTaskTypes(): array
    {
        return [
            self::TASK_TYPE_NORMAL => 'Normal',
            self::TASK_TYPE_START_POINT => 'Start Point',
            self::TASK_TYPE_END_POINT => 'End Point',
            self::TASK_TYPE_MILESTONE => 'Milestone',
            self::TASK_TYPE_RECURRING => 'Recurring',
        ];
    }

    /**
     * Get available task statuses.
     *
     * @return array<string, string>
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PENDING => 'Pending',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_IN_PROGRESS => 'In Progress',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_REFUSED => 'Refused',
            self::STATUS_ON_HOLD => 'On Hold',
        ];
    }

    /**
     * Get available priorities.
     *
     * @return array<string, string>
     */
    public static function getPriorities(): array
    {
        return [
            self::PRIORITY_LOW => 'Low',
            self::PRIORITY_NORMAL => 'Normal',
            self::PRIORITY_HIGH => 'High',
            self::PRIORITY_URGENT => 'Urgent',
        ];
    }

    /**
     * Scope a query to only include tasks owned by a specific user.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeOwnedBy($query, User $user)
    {
        return $query->where('owner_id', $user->id);
    }

    /**
     * Scope a query to only include tasks assigned to a specific user.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeAssignedTo($query, User $user)
    {
        return $query->where('assigned_to', $user->id);
    }

    /**
     * Scope a query to only include overdue tasks.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeOverdue($query)
    {
        return $query->where('end_date', '<', now())
            ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    /**
     * Scope a query to only include tasks that can be started.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeCanStart($query)
    {
        return $query->whereDoesntHave('dependsOnTask', function ($q) {
            $q->whereNotIn('status', [self::STATUS_COMPLETED]);
        });
    }
}
