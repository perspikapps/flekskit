<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Description
 *
 * Represents a description in the SynoPkgHub module.
 */
class Description extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_descriptions';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'version_id',
        'language_id',
        'description',
    ];

    /**
     * Get the language associated with the description.
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }
}
