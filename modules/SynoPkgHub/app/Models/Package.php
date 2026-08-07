<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Class Package
 *
 * Represents a package in the SynoPkgHub module.
 *
 * `package` is the GitHub "owner/repo" path this package was declared
 * from (this app's own identity key). `spk_package` is the DSM package
 * identity - the `package=` key from the .spk's own INFO manifest, which
 * DSM uses to track installed packages and upgrades. They are unrelated
 * strings that can differ; only `spk_package` belongs in the catalog feed.
 */
class Package extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_packages';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'github_repository_id',
        'name',
        'package',
        'spk_package',
        'url',
        'description',
    ];

    /**
     * Get the GitHub repository this package was imported from.
     *
     * @return BelongsTo<PackageGitRepository, Package>
     */
    public function githubRepository(): BelongsTo
    {
        return $this->belongsTo(PackageGitRepository::class);
    }

    /**
     * Get the versions associated with the package.
     *
     * @return HasMany
     */
    public function versions()
    {
        return $this->hasMany(Version::class);
    }

    /**
     * Get the descriptions associated with the package.
     *
     * @return HasManyThrough
     */
    public function descriptions()
    {
        return $this->hasManyThrough(Description::class, Version::class);
    }

    /**
     * Get the display names associated with the package.
     *
     * @return HasManyThrough
     */
    public function displayNames()
    {
        return $this->hasManyThrough(DisplayName::class, Version::class);
    }

    /**
     * Get the builds associated with the package, through its versions.
     *
     * @return HasManyThrough
     */
    public function builds()
    {
        return $this->hasManyThrough(Build::class, Version::class);
    }

    /**
     * Find a package by name.
     */
    public static function findByName(string $name): ?self
    {
        return self::where('name', $name)->first();
    }
}
