<?php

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
     *
     * @var string
     */
    protected $table = 'synopkg_icons';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'version_id',
        'size',
        'path',
    ];

    /**
     * Get the version associated with the icon.
     *
     * @return BelongsTo
     */
    public function version()
    {
        return $this->belongsTo(Version::class);
    }

    /**
     * Save the icon file.
     *
     * @param  UploadedFile  $file
     * @return void
     */
    public function saveFile($file)
    {
        $file->storeAs('icons', $this->path);
    }

    /**
     * Actions to perform after inserting an icon.
     *
     * @return void
     */
    protected function _afterInsert()
    {
        assert(file_exists(storage_path('app/icons/'.$this->path)));
    }

    /**
     * Actions to perform after deleting an icon.
     *
     * @return void
     */
    protected function _afterDelete()
    {
        $path = storage_path('app/icons/'.$this->path);
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
