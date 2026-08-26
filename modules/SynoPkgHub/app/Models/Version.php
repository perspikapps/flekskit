<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SynoPkgHub\Enums\VersionStatus;

/**
 * Class Version
 *
 * Represents a version of a package in the SynoPkgHub module.
 *
 * `version` is this app's own identity key for the row (the git release
 * tag it was declared from - see ImportRelease's updateOrCreate match).
 * `spk_version` is the DSM package version - the `version=` key from the
 * .spk's own INFO manifest, which DSM compares to decide whether an
 * upgrade is available. They are unrelated strings that can differ; only
 * `spk_version` belongs in the catalog feed.
 */
class Version extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_versions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'package_id',
        'version',
        'spk_version',
        'upstream_version',
        'changelog',
        'report_url',
        'spk_download_url',
        'distributor',
        'distributor_url',
        'maintainer',
        'maintainer_url',
        'dependencies',
        'conf_dependencies',
        'conflicts',
        'conf_conflicts',
        'conf_privilege',
        'conf_resource',
        'install_wizard',
        'upgrade_wizard',
        'startable',
        'license',
        'insert_date',
        'status',
    ];

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VersionStatus::class,
        ];
    }

    /**
     * Get the package associated with the version.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Get the descriptions associated with the version.
     */
    public function descriptions(): HasMany
    {
        return $this->hasMany(Description::class);
    }

    /**
     * Get the display names associated with the version.
     */
    public function displayNames(): HasMany
    {
        return $this->hasMany(DisplayName::class);
    }

    /**
     * Get the builds associated with the version.
     */
    public function builds(): HasMany
    {
        return $this->hasMany(Build::class);
    }

    /**
     * Get the icons associated with the version.
     */
    public function icons(): HasMany
    {
        return $this->hasMany(Icon::class);
    }

    /**
     * Get the version string.
     */
    public function getVersionStringAttribute(): string
    {
        return "{$this->upstream_version}-{$this->version}";
    }

    /**
     * Check if the version is a beta version.
     */
    public function getBetaAttribute(): bool
    {
        return ! is_null($this->report_url);
    }

    /**
     * Check if all builds are active.
     */
    public function getAllBuildsActiveAttribute(): bool
    {
        return $this->builds->every(fn ($build) => $build->active);
    }

    /**
     * Check if any builds are active.
     */
    public function getAnyBuildsActiveAttribute(): bool
    {
        return $this->builds->contains(fn ($build) => $build->active);
    }

    /**
     * Get the path for the version.
     */
    public function getPathAttribute(): string
    {
        return "{$this->package->name}/{$this->version}";
    }
}
