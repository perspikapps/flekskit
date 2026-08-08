<?php

/**
 * GithubRepository model
 *
 * @description Represents a GitHub repository tracked by a GitHub App installation.
 *              Soft-deletes are used so that removed repositories can be restored
 *              if the installation is re-authorised. The app and target are
 *              accessible through the related GithubAppInstallation record.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GithubRepository extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'installation_id',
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
     * Get the installation that linked this repository.
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(GithubAppInstallation::class, 'installation_id');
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
