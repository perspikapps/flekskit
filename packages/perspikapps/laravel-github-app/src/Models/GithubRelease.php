<?php

/**
 * GithubRelease model
 *
 * @description Represents a GitHub release associated with a tracked repository.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GithubRelease extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'repository_id',
        'release_tag',
        'release_url',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.releases', 'github_releases');
    }

    /**
     * Get the repository this release belongs to.
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class, 'repository_id');
    }
}
