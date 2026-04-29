<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Firmware
 *
 * Represents a firmware in the SynoPkgHub module.
 */
class Firmware extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_firmwares';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'version',
        'build',
        'type',
    ];

    /**
     * Find a firmware by build number.
     */
    public static function findByBuild(int $build): ?self
    {
        return self::where('build', $build)->first();
    }

    /**
     * Get the firmware string.
     */
    public function getFirmwareStringAttribute(): string
    {
        return "{$this->version}-{$this->build}";
    }
}
