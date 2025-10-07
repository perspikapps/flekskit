<?php

namespace Modules\Reflekt\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;

/**
 * Task Model
 *
 * @package Modules\Reflekt\Models
 * @description Represents a task in Reflekt with actionable structure
 * 
 * @property int $id
 * @property string $title
 * @property string $verb
 * @property string $outcome
 * @property string $objective
 * @property string $context
 * @property string $status
 * @property int|null $session_id
 * @property int|null $parent_task_id
 * @property int $link_convergence_count
 * @property \Carbon\Carbon|null $last_linked_at
 * @property array|null $matching_metadata
 * @property int|null $created_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Task extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reflekt_tasks';

    /**
     * Status constants
     */
    public const STATUS_CANDIDATE = 'candidate';
    public const STATUS_SELECTED = 'selected';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'verb',
        'outcome',
        'objective',
        'context',
        'status',
        'session_id',
        'parent_task_id',
        'link_convergence_count',
        'last_linked_at',
        'matching_metadata',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_linked_at' => 'datetime',
        'matching_metadata' => 'array',
    ];

    /**
     * Get the session this task belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    /**
     * Get the parent task.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function parentTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    /**
     * Get all child tasks.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function childTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    /**
     * Get the user who created this task.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get hierarchy links where this task is the parent.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(HierarchyLink::class, 'parent_task_id');
    }

    /**
     * Get hierarchy links where this task is the child.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function incomingLinks(): HasMany
    {
        return $this->hasMany(HierarchyLink::class, 'child_task_id');
    }

    /**
     * Check if the task is a candidate.
     *
     * @return bool
     */
    public function isCandidate(): bool
    {
        return $this->status === self::STATUS_CANDIDATE;
    }

    /**
     * Check if the task is selected.
     *
     * @return bool
     */
    public function isSelected(): bool
    {
        return $this->status === self::STATUS_SELECTED;
    }

    /**
     * Get all ancestors (parent chain) of this task.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAncestors()
    {
        $ancestors = collect();
        $current = $this->parentTask;

        while ($current) {
            $ancestors->push($current);
            $current = $current->parentTask;
        }

        return $ancestors;
    }

    /**
     * Get the full parent hierarchy chain including this task.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getHierarchyChain()
    {
        return $this->getAncestors()->reverse()->push($this);
    }

    /**
     * Calculate the relevance weight for this task based on link convergence.
     *
     * @param float $semanticSimilarity Base semantic similarity score (0-1.0)
     * @return float Final relevance score
     */
    public function calculateRelevanceWeight(float $semanticSimilarity): float
    {
        // Logarithmic scaling to prevent extreme dominance
        $convergenceBoost = log10($this->link_convergence_count + 1) * 0.2;
        
        // Recency factor: slight boost for recently linked tasks (within 30 days)
        $recencyBoost = 0;
        if ($this->last_linked_at && $this->last_linked_at->diffInDays(now()) <= 30) {
            $recencyBoost = 0.05;
        }
        
        // Calculate final relevance with max cap of 1.5x boost
        $finalRelevance = $semanticSimilarity * (1 + min($convergenceBoost + $recencyBoost, 0.5));
        
        return round($finalRelevance, 4);
    }

    /**
     * Get convergence confidence label.
     *
     * @return string
     */
    public function getConvergenceConfidence(): string
    {
        if ($this->link_convergence_count >= 30) {
            return 'High confidence';
        } elseif ($this->link_convergence_count >= 10) {
            return 'Medium confidence';
        } else {
            return 'Lower confidence';
        }
    }
}
