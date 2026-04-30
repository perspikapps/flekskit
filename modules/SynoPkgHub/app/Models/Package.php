<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Modules\SynoPkgHub\Database\Factories\PackageFactory;

/**
 * Class Package
 *
 * Represents a package in the SynoPkgHub module.
 */
class Package extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_packages';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'team_id',
        'name',
        'package',
        'url',
        'description',
    ];

    /**
     * Get the factory for the model.
     */
    protected static function newFactory(): PackageFactory
    {
        return PackageFactory::new();
    }

    /**
     * Get the team that owns this package.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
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
     * Get the screenshots associated with the package.
     *
     * @return HasMany
     */
    public function screenshots()
    {
        return $this->hasMany(Screenshot::class);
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
     * Find a package by name.
     */
    public static function findByName(string $name): ?self
    {
        return self::where('name', $name)->first();
    }
}
