<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Download
 *
 * Records a single successful catalog download redirect for a Build.
 * Used as the data source for the per-team consumption analytics UI.
 */
class Download extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_downloads';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'build_id',
        'architecture_id',
        'firmware_build',
        'ip_address',
        'user_agent',
    ];

    /**
     * Get the build that was downloaded.
     *
     * @return BelongsTo<Build, Download>
     */
    public function build(): BelongsTo
    {
        return $this->belongsTo(Build::class);
    }

    /**
     * Get the architecture requested for this download.
     *
     * @return BelongsTo<Architecture, Download>
     */
    public function architecture(): BelongsTo
    {
        return $this->belongsTo(Architecture::class);
    }
}
