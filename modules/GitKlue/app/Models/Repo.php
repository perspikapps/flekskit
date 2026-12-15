<?php

/**
 * Repo model
 *
 * @description A GitHub repository a GitKlue user has connected. Access is
 *              decided by `is_first_free`, `paid`, or the user holding Pro.
 */

namespace Modules\GitKlue\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\GitKlue\Database\Factories\RepoFactory;
use Modules\GitKlue\Enums\Tier;

class Repo extends Model
{
    /** @use HasFactory<RepoFactory> */
    use HasFactory;

    /**
     * Table name with module prefix.
     *
     * @var string
     */
    protected $table = 'gitklue_repos';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'owner',
        'name',
        'github_id',
        'default_branch',
        'is_private',
        'is_first_free',
        'paid',
        'last_viewed_at',
    ];

    /**
     * Attribute casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'is_private' => 'boolean',
            'is_first_free' => 'boolean',
            'paid' => 'boolean',
            'last_viewed_at' => 'datetime',
        ];
    }

    /**
     * The owning GitKlue user.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Purchases that unlocked this repository.
     *
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'repo_id');
    }

    /**
     * The `owner/name` GitHub identifier.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->owner}/{$this->name}";
    }

    /**
     * The repository's page on GitHub.
     */
    public function getGithubUrlAttribute(): string
    {
        return rtrim((string) config('gitklue.github.web_url'), '/')."/{$this->owner}/{$this->name}";
    }

    /**
     * Whether the given tier may read this repository's graph and commits.
     *
     * Pro bypasses the slot limit entirely; everyone else needs the repository
     * to be either their free one or an explicitly purchased one.
     */
    public function isUnlockedFor(Tier $tier): bool
    {
        return $tier->hasUnlimitedRepos() || $this->is_first_free || $this->paid;
    }

    /**
     * Scope to the repositories belonging to a user.
     *
     * @param  Builder<Repo>  $query
     * @return Builder<Repo>
     */
    public function scopeOwnedBy(Builder $query, User|int $user): Builder
    {
        return $query->where('user_id', $user instanceof User ? $user->getKey() : $user);
    }

    /**
     * Resolve the factory for this model.
     */
    protected static function newFactory(): RepoFactory
    {
        return RepoFactory::new();
    }
}
