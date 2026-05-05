<?php

/**
 * GithubRepository model
 *
 * @description Represents a GitHub repository tracked by a GitHub App installation.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GithubRepository extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'app_id',
        'installation_id',
        'tenant_id',
        'full_name',
        'name',
        'description',
        'url',
        'allowed_event_types',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowed_event_types' => 'array',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.repositories', 'github_repositories');
    }

    /**
     * Get the GitHub App that owns this repository.
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'app_id');
    }

    /**
     * Get the installation that linked this repository.
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(GithubInstallation::class, 'installation_id');
    }

    /**
     * Get the releases for this repository.
     */
    public function releases(): HasMany
    {
        return $this->hasMany(GithubRelease::class, 'repository_id');
    }

    /**
     * Get the webhook logs for this repository.
     */
    public function webhookLogs(): HasMany
    {
        return $this->hasMany(GithubWebhookLog::class, 'repository_id');
    }
}
