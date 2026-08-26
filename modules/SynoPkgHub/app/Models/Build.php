<?php

namespace Modules\SynoPkgHub\Models;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Modules\SynoPkgHub\Enums\BuildStatus;

/**
 * Class Build
 *
 * Represents a build in the SynoPkgHub module.
 */
class Build extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_builds';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'version_id',
        'firmware_id',
        'publisher_user_id',
        'asset_id',
        'extract_size',
        'size',
        'path',
        'url',
        'checksum',
        'status',
        'insert_date',
        'active',
    ];

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BuildStatus::class,
            'active' => 'boolean',
        ];
    }

    /**
     * Whether this build is actually eligible to be advertised to DSM: its
     * .spk was successfully downloaded/parsed (status=Ready) and it hasn't
     * been manually taken offline (active).
     */
    public function getServableAttribute(): bool
    {
        return $this->status === BuildStatus::Ready && $this->active;
    }

    /**
     * Get the version associated with the build.
     *
     * @return BelongsTo
     */
    public function version()
    {
        return $this->belongsTo(Version::class);
    }

    /**
     * Get the firmware associated with the build.
     *
     * @return BelongsTo
     */
    public function firmware()
    {
        return $this->belongsTo(Firmware::class);
    }

    /**
     * Get the downloads associated with the build.
     *
     * @return HasMany
     */
    public function downloads()
    {
        return $this->hasMany(Download::class);
    }

    /**
     * Get the architectures associated with the build.
     *
     * @return BelongsToMany
     */
    public function architectures()
    {
        return $this->belongsToMany(Architecture::class, 'synopkg_build_architecture', 'build_id', 'architecture_id');
    }

    /**
     * Generate the filename for the build.
     *
     * @param  string  $package
     * @param  string  $version
     * @param  string  $firmware
     * @param  array  $architectures
     * @return string
     */
    public static function generateFilename($package, $version, $firmware, $architectures)
    {
        return sprintf(
            '%s.v%d.f%d[%s].spk',
            $package,
            $version,
            $firmware,
            implode('-', array_map(function ($a) {
                return $a->code;
            }, $architectures))
        );
    }

    /**
     * Save the build file.
     *
     * @param  UploadedFile  $file
     * @return void
     */
    public function saveFile($file)
    {
        $file->storeAs('spk', $this->path);
    }

    /**
     * Calculate the MD5 checksum of the build file.
     *
     * @return string
     *
     * @throws Exception
     */
    public function calculateMd5()
    {
        if (! $this->path) {
            throw new Exception('Path cannot be empty.');
        }

        $filePath = storage_path('app/spk/'.$this->path);

        if (! file_exists($filePath)) {
            throw new Exception("File not found at path: $filePath");
        }

        return md5_file($filePath);
    }

    /**
     * Delete the build's .spk file from disk when the record is deleted.
     */
    protected static function booted(): void
    {
        static::deleted(function (Build $build) {
            if (! $build->path) {
                return;
            }

            $path = storage_path('app/spk/'.$build->path);

            if (file_exists($path)) {
                unlink($path);
            }
        });
    }
}
