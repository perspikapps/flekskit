<?php

/**
 * GitHubApp model
 *
 * @description Represents a GitHub application registration with client ID and secret.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class GitHubApp extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'client_id',
        'client_secret',
        'webhook_secret',
        'app_id',
        'private_key',
        'is_active',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.apps', 'github_apps');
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
            if ($model->isDirty('client_secret')) {
                $model->client_secret = Crypt::encryptString($model->client_secret);
            }

            if ($model->isDirty('webhook_secret') && $model->webhook_secret) {
                $model->webhook_secret = Crypt::encryptString($model->webhook_secret);
            }

            if ($model->isDirty('private_key') && $model->private_key) {
                $model->private_key = Crypt::encryptString($model->private_key);
            }
        });
    }

    /**
     * Get the decrypted client secret.
     */
    public function getClientSecretDecrypted(): ?string
    {
        return $this->client_secret ? Crypt::decryptString($this->client_secret) : null;
    }

    /**
     * Get the decrypted webhook secret.
     */
    public function getWebhookSecretDecrypted(): ?string
    {
        return $this->webhook_secret ? Crypt::decryptString($this->webhook_secret) : null;
    }

    /**
     * Get the decrypted private key.
     */
    public function getPrivateKeyDecrypted(): ?string
    {
        return $this->private_key ? Crypt::decryptString($this->private_key) : null;
    }

    /**
     * Get the app installations.
     */
    public function installations(): HasMany
    {
        return $this->hasMany(GitHubInstallation::class, 'github_app_id');
    }

    /**
     * Get the authorization URL for this app.
     */
    public function getAuthorizationUrl(?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        $params = [
            'client_id' => $this->client_id,
            'state' => $state ?? csrf_token(),
        ];

        if ($redirectUrl) {
            $params['redirect_uri'] = $redirectUrl;
        }

        if ($scopes) {
            $params['scope'] = implode(' ', $scopes);
        } elseif (! empty(config('github-app.oauth.scopes'))) {
            $params['scope'] = implode(' ', config('github-app.oauth.scopes'));
        }

        return config('github-app.oauth.authorize_url').'?'.http_build_query($params);
    }
}
