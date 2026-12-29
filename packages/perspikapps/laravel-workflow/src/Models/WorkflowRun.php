<?php

namespace Perspikapps\LaravelWorkflow\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One execution of a workflow, with its own copy of the steps.
 *
 * @property-read int $progress Percentage of completed steps, 0 to 100
 */
class WorkflowRun extends Model
{
    protected $fillable = ['workflow_id', 'team_id', 'user_id', 'name', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<WorkflowRunStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowRunStep::class)->orderBy('position');
    }

    /**
     * The runs this user may see. Keep in step with WorkflowRunPolicy::view().
     *
     * @param  Builder<static>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id)
            ->whereIn('team_id', $user->allTeams()->modelKeys());
    }

    /**
     * @return Attribute<int, never>
     */
    protected function progress(): Attribute
    {
        return Attribute::get(fn (): int => $this->steps->isEmpty()
            ? 0
            : intdiv(100 * $this->steps->whereNotNull('completed_at')->count(), $this->steps->count()));
    }
}
