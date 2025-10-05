<?php

namespace Modules\Skedulr\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * TaskConstraint Model
 *
 * @package Modules\Skedulr\Models
 * @description Represents a constraint on a task (time, duration, etc.)
 *
 * @property int $id
 * @property int $task_id
 * @property string $constraint_type
 * @property int|null $reference_task_id
 * @property Carbon|null $reference_date
 * @property int|null $reference_value
 * @property bool $is_active
 * @property string|null $notes
 * @property-read Task $task
 * @property-read Task|null $referenceTask
 */
class TaskConstraint extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skedulr_task_constraints';

    /**
     * Constraint type constants
     */
    public const TYPE_START_NOT_BEFORE = 'start_not_before';
    public const TYPE_START_NOT_AFTER = 'start_not_after';
    public const TYPE_END_NOT_BEFORE = 'end_not_before';
    public const TYPE_END_NOT_AFTER = 'end_not_after';
    public const TYPE_MUST_START_ON = 'must_start_on';
    public const TYPE_MUST_FINISH_ON = 'must_finish_on';
    public const TYPE_MIN_DURATION = 'min_duration';
    public const TYPE_MAX_DURATION = 'max_duration';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'task_id',
        'constraint_type',
        'reference_task_id',
        'reference_date',
        'reference_value',
        'is_active',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'reference_date' => 'datetime',
        'reference_value' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the task that has this constraint.
     *
     * @return BelongsTo<Task, TaskConstraint>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * Get the reference task (if constraint is relative to another task).
     *
     * @return BelongsTo<Task, TaskConstraint>
     */
    public function referenceTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'reference_task_id');
    }

    /**
     * Check if this constraint uses a date reference.
     */
    public function usesDateReference(): bool
    {
        return in_array($this->constraint_type, [
            self::TYPE_START_NOT_BEFORE,
            self::TYPE_START_NOT_AFTER,
            self::TYPE_END_NOT_BEFORE,
            self::TYPE_END_NOT_AFTER,
            self::TYPE_MUST_START_ON,
            self::TYPE_MUST_FINISH_ON,
        ]);
    }

    /**
     * Check if this constraint uses a duration reference.
     */
    public function usesDurationReference(): bool
    {
        return in_array($this->constraint_type, [
            self::TYPE_MIN_DURATION,
            self::TYPE_MAX_DURATION,
        ]);
    }

    /**
     * Get available constraint types.
     *
     * @return array<string, string>
     */
    public static function getConstraintTypes(): array
    {
        return [
            self::TYPE_START_NOT_BEFORE => 'Start Not Before',
            self::TYPE_START_NOT_AFTER => 'Start Not After',
            self::TYPE_END_NOT_BEFORE => 'End Not Before',
            self::TYPE_END_NOT_AFTER => 'End Not After',
            self::TYPE_MUST_START_ON => 'Must Start On',
            self::TYPE_MUST_FINISH_ON => 'Must Finish On',
            self::TYPE_MIN_DURATION => 'Minimum Duration',
            self::TYPE_MAX_DURATION => 'Maximum Duration',
        ];
    }
}
