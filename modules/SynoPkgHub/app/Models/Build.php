<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;

/**
 * Class Build
 *
 * Represents a build in the SynoPkgHub module.
 */
class Build extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_builds';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'version_id',
        'firmware_id',
        'publisher_user_id',
        'asset_id', // Updated field
        'extract_size',
        'path',
        'checksum', // Updated field
        'insert_date',
        'active',
    ];

    /**
     * Get the version associated with the build.
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    /**
     * Get the firmware associated with the build.
     */
    public function firmware(): BelongsTo
    {
        return $this->belongsTo(Firmware::class);
    }

    /**
     * Get the downloads associated with the build.
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    /**
     * Get the architectures associated with the build.
     */
    public function architectures(): BelongsToMany
    {
        return $this->belongsToMany(Architecture::class, 'synopkg_build_architecture', 'build_id', 'architecture_id');
    }

    /**
     * Generate the filename for the build.
     */
    public static function generateFilename(string $package, string $version, string $firmware, array $architectures): string
    {
        return sprintf(
            '%s.v%d.f%d[%s].spk',
            $package,
            $version,
            $firmware,
            implode('-', array_map(static function ($a) {
                return $a->code;
            }, $architectures))
        );
    }

    /**
     * Save the build file.
     */
    public function saveFile(UploadedFile $file): void
    {
        $file->storeAs('spk', $this->path);
    }

    /**
     * Calculate the MD5 checksum of the build file.
     *
     * @throws Exception
     */
    public function calculateMd5(): string
    {
        if (! $this->path) {
            throw new Exception('Path cannot be empty.');
        }

        $filePath = storage_path('app/spk/'.$this->path);

        if (! file_exists($filePath)) {
            throw new Exception("File not found at path: {$filePath}");
        }

        return md5_file($filePath);
    }

    /**
     * Actions to perform after inserting a build.
     */
    protected function _afterInsert(): void
    {
        assert(file_exists(storage_path('app/spk/'.$this->path)));
    }

    /**
     * Actions to perform after deleting a build.
     */
    protected function _afterDelete(): void
    {
        $path = storage_path('app/spk/'.$this->path);
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
