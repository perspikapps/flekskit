<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\SynoPkgHub\Database\Factories\PackageGitRepositoryFactory;

/**
 * Class PackageGitRepository
 *
 * Represents a GitHub repository declared by a team in the SynoPkgHub module.
 * A repository is uniquely identified within a team, but the same repository
 * URL may be declared by multiple teams.
 *
 * @property int $id
 * @property int $team_id
 * @property string $url
 * @property string|null $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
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
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'team_id',
        'url',
        'name',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): PackageGitRepositoryFactory
    {
        return PackageGitRepositoryFactory::new();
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
     * Get the import log entries for this repository.
     *
     * @return HasMany<ImportLog>
     */
    public function importLogs(): HasMany
    {
        return $this->hasMany(ImportLog::class, 'github_repository_id');
    }
}
