<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SynoPkgHub\Database\Factories\VersionFactory;

/**
 * Class Version
 *
 * Represents a version of a package in the SynoPkgHub module.
 */
class Version extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_versions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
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
     * Get the factory for the model.
     */
    protected static function newFactory(): VersionFactory
    {
        return VersionFactory::new();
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

    /**
     * Actions to perform after inserting a version.
     *
     * @return void
     */
    protected function _afterInsert()
    {
        assert(file_exists(storage_path("app/data/{$this->path}")));
    }

    /**
     * Actions to perform after deleting a version.
     *
     * @return void
     */
    protected function _afterDelete()
    {
        $path = storage_path("app/data/{$this->path}");
        if (file_exists($path)) {
            rmdir($path);
        }
    }
}
