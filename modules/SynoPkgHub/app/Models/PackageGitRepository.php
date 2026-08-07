<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\SynoPkgHub\Database\Factories\PackageGitRepositoryFactory;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;

/**
 * Class PackageGitRepository
 *
 * Represents a GitHub repository declared by a team in the SynoPkgHub module.
 * A repository is uniquely identified within a team, but the same repository
 * URL may be declared by multiple teams.
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $github_repository_id
 * @property string $url
 * @property string|null $name
 * @property bool $watch_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read GithubAppRepository|null $githubAppRepository
 */
class PackageGitRepository extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_github_repositories';

    /**
     * Mirrors the column's DB-level default so a freshly created instance
     * reflects it in memory without requiring a round-trip refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'watch_enabled' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'team_id',
        'github_repository_id',
        'url',
        'name',
        'watch_enabled',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): PackageGitRepositoryFactory
    {
        return PackageGitRepositoryFactory::new();
    }

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'watch_enabled' => 'boolean',
        ];
    }

    /**
     * Get the team that owns this repository declaration.
     *
     * @return BelongsTo<Team, PackageGitRepository>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the GitHub App repository this declaration was connected from.
     *
     * @return BelongsTo<GithubAppRepository, PackageGitRepository>
     */
    public function githubAppRepository(): BelongsTo
    {
        return $this->belongsTo(GithubAppRepository::class, 'github_repository_id');
    }

    /**
     * Get the import log entries for this repository.
     *
     * @return HasMany<ImportLog>
     */
    public function importLogs(): HasMany
    {
        return $this->hasMany(ImportLog::class, 'github_repository_id');
    }

    /**
     * Get the catalog grants sharing this repository with other teams.
     *
     * @return HasMany<CatalogGrant>
     */
    public function grants(): HasMany
    {
        return $this->hasMany(CatalogGrant::class, 'package_git_repository_id');
    }

    /**
     * Scope to repositories visible to the given team: those it owns, plus
     * those shared with it through an enabled CatalogGrant. Mirrors the
     * opt-in visibility pattern of the laravel-github-app package's
     * GithubAppVisibility, adapted to SynoPkgHub's own domain.
     */
    public function scopeVisibleForTeam(Builder $query, int $teamId): Builder
    {
        return $query->where(function (Builder $q) use ($teamId) {
            $q->where('team_id', $teamId)
                ->orWhereHas('grants', fn (Builder $g) => $g
                    ->where('granted_team_id', $teamId)
                    ->where('enabled', true));
        });
    }
}
