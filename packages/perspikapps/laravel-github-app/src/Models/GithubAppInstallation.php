<?php

/**
 * GithubAppInstallation model
 *
 * @description Represents an installation of a GitHub App for a specific user or organisation.
 *              The primary key is the GitHub-assigned installation ID (non-auto-increment).
 *              Linked to a GithubTarget via `target_id` (GitHub numeric account ID).
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationUpdatedEvent;

class GithubAppInstallation extends Model
{
    use SoftDeletes;

    /**
     * The primary key is the GitHub-assigned installation ID (not auto-incremented).
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The primary key is not auto-incrementing (GitHub assigns it).
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The primary key type.
     *
     * @var string
     */
    protected $keyType = 'integer';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'id',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'target_id',
        'target_login',
        'metadata',
        'status',
        'installed_at',
        'uninstalled_at',
    ];

    /**
     * The attributes kept out of arrays and JSON.
     *
     * @var array<string>
     */
    protected $hidden = ['access_token', 'refresh_token'];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'target_id' => 'integer',
            'metadata' => 'array',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'installed_at' => 'datetime',
            'uninstalled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $appInstallation) {
            try {
                GithubAppInstallationUpdatedEvent::dispatch($appInstallation);
            } catch (\Throwable $e) {
                // Non-fatal: the refresh will succeed later via a manual action or webhook.
                Log::warning('GithubAppInstallationUpdatedEvent failed after installation creation', [
                    'installation_id' => $appInstallation->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });

        static::updated(function (self $appInstallation) {
            try {
                GithubAppInstallationUpdatedEvent::dispatch($appInstallation);
            } catch (\Throwable $e) {
                // Non-fatal: the refresh will succeed later via a manual action or webhook.
                Log::warning('GithubAppInstallationUpdatedEvent failed after installation update', [
                    'installation_id' => $appInstallation->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.installations', 'github_installations');
    }

    /**
     * Get the webhook logs for this installati
     * on.
     */
    public function webhookLogs(): HasMany
    {
        return $this->hasMany(GithubWebhookLog::class, 'installation_id');
    }

    /**
     * Get the repositories linked to this installation.
     */
    public function repositories(): HasMany
    {
        return $this->hasMany(GithubRepository::class, 'installation_id');
    }

    /**
     * Get the OAuth target (GitHub user/org) that authorised this installation.
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(GithubTarget::class, 'target_id', 'id');
    }
}
