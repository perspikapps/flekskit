<?php

namespace Modules\SynoPkgHub\Models;

use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Modules\SynoPkgHub\Database\Factories\BuildFactory;

/**
 * Class Build
 *
 * Represents a build in the SynoPkgHub module.
 */
class Build extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_builds';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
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
     * Get the factory for the model.
     */
    protected static function newFactory(): BuildFactory
    {
        return BuildFactory::new();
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
     * Actions to perform after inserting a build.
     *
     * @return void
     */
    protected function _afterInsert()
    {
        assert(file_exists(storage_path('app/spk/'.$this->path)));
    }

    /**
     * Actions to perform after deleting a build.
     *
     * @return void
     */
    protected function _afterDelete()
    {
        $path = storage_path('app/spk/'.$this->path);
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
