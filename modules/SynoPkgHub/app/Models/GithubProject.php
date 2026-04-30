<?php

/**
 * GithubProject Model
 *
 * @description Represents a GitHub repository declared by a team for Synology package management.
 */

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GithubProject extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_github_projects';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'team_id',
        'full_name',
        'name',
        'description',
        'url',
    ];

    /**
     * Get the GitHub releases associated with the project.
     */
    public function releases(): HasMany
    {
        return $this->hasMany(GithubRelease::class, 'github_project_id');
    }
}
