<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Class Package
 *
 * Represents a package in the SynoPkgHub module.
 */
class Package extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_packages';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'name',
        'package',
        'url',
        'description',
    ];

    /**
     * Get the versions associated with the package.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(Version::class);
    }

    /**
     * Get the screenshots associated with the package.
     */
    public function screenshots(): HasMany
    {
        return $this->hasMany(Screenshot::class);
    }

    /**
     * Get the descriptions associated with the package.
     */
    public function descriptions(): HasManyThrough
    {
        return $this->hasManyThrough(Description::class, Version::class);
    }

    /**
     * Get the display names associated with the package.
     */
    public function displayNames(): HasManyThrough
    {
        return $this->hasManyThrough(DisplayName::class, Version::class);
    }

    /**
     * Find a package by name.
     */
    public static function findByName(string $name): ?self
    {
        return self::where('name', $name)->first();
    }
}
