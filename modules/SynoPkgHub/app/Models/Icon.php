<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

/**
 * Class Icon
 *
 * Represents an icon in the SynoPkgHub module.
 */
class Icon extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_icons';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'version_id',
        'size',
        'path',
    ];

    /**
     * Get the version associated with the icon.
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    /**
     * Save the icon file.
     */
    public function saveFile(UploadedFile $file): void
    {
        $file->storeAs('icons', $this->path);
    }

    /**
     * Actions to perform after inserting an icon.
     */
    protected function _afterInsert(): void
    {
        assert(file_exists(storage_path('app/icons/'.$this->path)));
    }

    /**
     * Actions to perform after deleting an icon.
     */
    protected function _afterDelete(): void
    {
        $path = storage_path('app/icons/'.$this->path);
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
