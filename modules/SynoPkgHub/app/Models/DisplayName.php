<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class DisplayName
 *
 * Represents a display name in the SynoPkgHub module.
 */
class DisplayName extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_display_names';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'version_id',
        'language_id',
        'display_name',
    ];

    /**
     * Get the language associated with the display name.
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }
}
