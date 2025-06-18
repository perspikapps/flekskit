<?php

/**
 * GitHubInstallation model
 *
 * @description Represents an installation of a GitHub App for a specific user or organization.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class GitHubInstallation extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'github_app_id',
        'user_id',
        'installation_id',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'target_type',
        'target_id',
        'metadata',
        'status',
        'installed_at',
        'uninstalled_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'metadata' => 'array',
        'token_expires_at' => 'datetime',
        'installed_at' => 'datetime',
        'uninstalled_at' => 'datetime',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.installations', 'github_installations');
    }

    /**
     * Boot the model.
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        // Encrypt sensitive data before saving
        static::saving(function ($model) {
            if ($model->isDirty('access_token') && $model->access_token) {
                $model->access_token = Crypt::encryptString($model->access_token);
            }

            if ($model->isDirty('refresh_token') && $model->refresh_token) {
                $model->refresh_token = Crypt::encryptString($model->refresh_token);
            }
        });
    }

    /**
     * Get the application that this installation belongs to.
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(GitHubApp::class, 'github_app_id');
    }

    /**
     * Get the decrypted access token.
     */
    public function getAccessTokenDecrypted(): ?string
    {
        return $this->access_token ? Crypt::decryptString($this->access_token) : null;
    }

    /**
     * Get the decrypted refresh token.
     */
    public function getRefreshTokenDecrypted(): ?string
    {
        return $this->refresh_token ? Crypt::decryptString($this->refresh_token) : null;
    }

    /**
     * Check if the installation is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active' &&
            $this->installed_at !== null &&
            $this->uninstalled_at === null;
    }

    /**
     * Check if the token is expired.
     */
    public function isTokenExpired(): bool
    {
        return $this->token_expires_at === null ||
            $this->token_expires_at->isPast();
    }

    /**
     * Get the metadata attribute value for a specific key.
     *
     * @param  mixed  $default
     * @return mixed
     */
    public function getMetadata(string $key, $default = null)
    {
        if (isset($this->metadata[$key])) {
            return $this->metadata[$key];
        }

        return $default;
    }

    /**
     * Set a metadata attribute value.
     *
     * @param  mixed  $value
     * @return $this
     */
    public function setMetadata(string $key, $value)
    {
        $metadata = $this->metadata ?? [];
        $metadata[$key] = $value;
        $this->metadata = $metadata;

        return $this;
    }
}
