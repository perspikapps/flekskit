<?php

/**
 * GithubWebhookLog model
 *
 * @description Represents a logged GitHub webhook event received by the application.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GithubWebhookLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'app_id',
        'installation_id',
        'repository_id',
        'event_type',
        'action',
        'target_id',
        'delivery_id',
        'payload',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'target_id' => 'integer',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.webhook_logs', 'github_webhook_logs');
    }

    /**
     * Get the GitHub App that received this webhook.
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'app_id');
    }

    /**
     * Get the installation associated with this webhook.
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(GithubAppInstallation::class, 'installation_id');
    }

    /**
     * Get the repository associated with this webhook.
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class, 'repository_id');
    }
}
