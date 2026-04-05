<?php

/**
 * GithubApp model
 *
 * @description Represents a GitHub application registration with client ID and secret.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;

class GithubApp extends Model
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
        'private_key',
        'is_active',
        'metadata',
        'sync_status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_active' => 'boolean',
            'sync_status' => SyncStatus::class,
        ];
    }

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
    public function installs(): HasMany
    {
        return $this->hasMany(GithubAppInstall::class, 'app_id');
    }

    /**
     * The tenant that owns the GitHub App.
     *
     * @return BelongsTo
     */
    public function tenant()
    {
        $tenantModel = config('github-app.tenant_model', Team::class);

        return $this->belongsTo($tenantModel, 'tenant_id');
    }

    /**
     * Determine if the app is active (has at least one installation).
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->installs()->count() > 0;
    }

    /**
     * Get the enabled domain for this app.
     */
    public function getEnabledDomain(): ?string
    {
        $value = data_get($this->metadata, 'enabled_domain');

        return is_string($value) && filled($value) ? $value : null;
    }

    /**
     * Check if the app is visible on the current domain.
     */
    public function isVisibleOnCurrentDomain(): bool
    {
        $enabledDomain = $this->getEnabledDomain();

        if (blank($enabledDomain)) {
            return false;
        }

        $requestHost = request()->getHost();
        $currentDomain = filled($requestHost)
            ? $requestHost
            : (parse_url(config('app.url'), PHP_URL_HOST) ?: null);

        return filled($currentDomain) && $enabledDomain === $currentDomain;
    }
}
