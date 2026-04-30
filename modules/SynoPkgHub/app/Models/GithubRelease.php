<?php

/**
 * GithubRelease Model
 *
 * @description Represents a GitHub release associated with a declared project.
 */

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GithubRelease extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_github_releases';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'github_project_id',
        'release_tag',
        'release_url',
        'spk_url',
    ];

    /**
     * Get the project this release belongs to.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(GithubProject::class, 'github_project_id');
    }
}
