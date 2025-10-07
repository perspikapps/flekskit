<?php

namespace Modules\Reflekt\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HierarchyLink Model
 *
 * @package Modules\Reflekt\Models
 * @description Represents a parent-child relationship between tasks in a session
 * 
 * @property int $id
 * @property int $parent_task_id
 * @property int $child_task_id
 * @property int $session_id
 * @property string $link_type
 * @property string $status
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class HierarchyLink extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reflekt_hierarchy_links';

    /**
     * Link type constants
     */
    public const TYPE_REFINED_NEW = 'refined_new';
    public const TYPE_LINKED_EXISTING = 'linked_existing';

    /**
     * Status constants
     */
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DEPRECATED = 'deprecated';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'parent_task_id',
        'child_task_id',
        'session_id',
        'link_type',
        'status',
    ];

    /**
     * Get the parent task in this link.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function parentTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    /**
     * Get the child task in this link.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function childTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'child_task_id');
    }

    /**
     * Get the session this link was created in.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    /**
     * Check if the link is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if the link represents a new refinement.
     *
     * @return bool
     */
    public function isRefinedNew(): bool
    {
        return $this->link_type === self::TYPE_REFINED_NEW;
    }

    /**
     * Check if the link connects to an existing task.
     *
     * @return bool
     */
    public function isLinkedExisting(): bool
    {
        return $this->link_type === self::TYPE_LINKED_EXISTING;
    }
}
