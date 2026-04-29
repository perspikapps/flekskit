<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Version
 *
 * Represents a version of a package in the SynoPkgHub module.
 */
class Version extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_versions';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'package_id',
        'version',
        'upstream_version',
        'changelog',
        'report_url',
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
    ];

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
     * Get the service dependencies associated with the version.
     */
    public function serviceDependencies(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'version_service_dependency');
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
        return $this->builds->every(static fn ($build) => $build->active);
    }

    /**
     * Check if any builds are active.
     */
    public function getAnyBuildsActiveAttribute(): bool
    {
        return $this->builds->contains(static fn ($build) => $build->active);
    }

    /**
     * Get the path for the version.
     */
    public function getPathAttribute(): string
    {
        return "{$this->package->name}/{$this->version}";
    }

    /**
     * Actions to perform after inserting a version.
     */
    protected function _afterInsert(): void
    {
        assert(file_exists(storage_path("app/data/{$this->path}")));
    }

    /**
     * Actions to perform after deleting a version.
     */
    protected function _afterDelete(): void
    {
        $path = storage_path("app/data/{$this->path}");
        if (file_exists($path)) {
            rmdir($path);
        }
    }
}
