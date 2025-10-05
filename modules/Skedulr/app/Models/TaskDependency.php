<?php

namespace Modules\Skedulr\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * TaskDependency Model
 *
 * @package Modules\Skedulr\Models
 * @description Represents a dependency relationship between two tasks with dependency type and lag time
 *
 * @property int $id
 * @property int $task_id
 * @property int $depends_on_task_id
 * @property string $dependency_type
 * @property int $lag_minutes
 * @property-read Task $task
 * @property-read Task $dependsOnTask
 */
class TaskDependency extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skedulr_task_dependencies';

    /**
     * Dependency type constants
     */
    public const TYPE_FINISH_TO_START = 'finish_to_start'; // Default: Task B starts when Task A finishes
    public const TYPE_START_TO_START = 'start_to_start';   // Task B starts when Task A starts
    public const TYPE_FINISH_TO_FINISH = 'finish_to_finish'; // Task B finishes when Task A finishes
    public const TYPE_START_TO_FINISH = 'start_to_finish';  // Task B finishes when Task A starts

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'task_id',
        'depends_on_task_id',
        'dependency_type',
        'lag_minutes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'lag_minutes' => 'integer',
    ];

    /**
     * Get the task that has this dependency.
     *
     * @return BelongsTo<Task, TaskDependency>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * Get the task that this task depends on.
     *
     * @return BelongsTo<Task, TaskDependency>
     */
    public function dependsOnTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'depends_on_task_id');
    }

    /**
     * Get available dependency types.
     *
     * @return array<string, string>
     */
    public static function getDependencyTypes(): array
    {
        return [
            self::TYPE_FINISH_TO_START => 'Finish to Start',
            self::TYPE_START_TO_START => 'Start to Start',
            self::TYPE_FINISH_TO_FINISH => 'Finish to Finish',
            self::TYPE_START_TO_FINISH => 'Start to Finish',
        ];
    }
}
