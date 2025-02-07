<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Description
 *
 * Represents a description in the SynoPkgHub module.
 */
class Description extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_descriptions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'version_id',
        'language_id',
        'description',
    ];

    /**
     * Get the language associated with the description.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function language()
    {
        return $this->belongsTo(Language::class);
    }
}
