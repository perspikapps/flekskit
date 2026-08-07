<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\SynoPkgHub\Database\Factories\CatalogGrantFactory;

/**
 * Class CatalogGrant
 *
 * Opts a team into read-only visibility of another team's repository
 * catalog. Anchored on the repository (not individual packages) so the
 * grant cascades to every package imported from it. No record means the
 * repository is not shared; a record with `enabled = false` keeps a
 * revoked grant around for auditing.
 *
 * @property int $id
 * @property int $package_git_repository_id
 * @property int $granted_team_id
 * @property int|null $granted_by_user_id
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PackageGitRepository $repository
 * @property-read Team $grantedTeam
 * @property-read User|null $grantedBy
 */
class CatalogGrant extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_catalog_grants';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'package_git_repository_id',
        'granted_team_id',
        'granted_by_user_id',
        'enabled',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): CatalogGrantFactory
    {
        return CatalogGrantFactory::new();
    }

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    /**
     * Get the repository this grant shares access to.
     *
     * @return BelongsTo<PackageGitRepository, CatalogGrant>
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(PackageGitRepository::class, 'package_git_repository_id');
    }

    /**
     * Get the team that was granted access.
     *
     * @return BelongsTo<Team, CatalogGrant>
     */
    public function grantedTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'granted_team_id');
    }

    /**
     * Get the user who created this grant, if known.
     *
     * @return BelongsTo<User, CatalogGrant>
     */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_user_id');
    }
}
