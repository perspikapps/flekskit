<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\SynoPkgHub\Database\Factories\FirmwareFactory;

/**
 * Class Firmware
 *
 * Represents a firmware in the SynoPkgHub module.
 */
class Firmware extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_firmwares';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'version',
        'build',
        'type',
    ];

    /**
     * Get the factory for the model.
     */
    protected static function newFactory(): FirmwareFactory
    {
        return FirmwareFactory::new();
    }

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
