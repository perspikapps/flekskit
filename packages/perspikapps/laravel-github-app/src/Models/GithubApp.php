<?php

/**
 * GithubApp model
 *
 * @description Represents a GitHub application registration with client ID and secret.
 *              The primary key is the GitHub-assigned numeric App ID.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Crypt;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;

class GithubApp extends Model
{
    /**
     * The primary key is the GitHub-assigned numeric App ID (not auto-incremented).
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
        'name',
        'slug',
        'client_id',
        'client_secret',
        'webhook_secret',
        'private_key',
        'is_active',
        'permissions',
        'events',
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
            'id' => 'integer',
            'permissions' => 'array',
            'events' => 'array',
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
     * Get the app installations (via OAuth-authorised targets).
     */
    public function installations(): HasManyThrough
    {
        return $this->hasManyThrough(
            GithubInstallation::class,
            GithubTarget::class,
            'app_id',   // FK on github_targets
            'target_id', // FK on github_installations
            'id',        // Local key on github_apps
            'id'         // Local key on github_targets
        );
    }

    /**
     * Get the OAuth-authorised targets for this app.
     */
    public function targets(): HasMany
    {
        return $this->hasMany(GithubTarget::class, 'app_id');
    }

    /**
     * Get the webhook logs for this app.
     */
    public function webhookLogs(): HasMany
    {
        return $this->hasMany(GithubWebhookLog::class, 'app_id');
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
     * Determine if the app is active (has at least one authorised target).
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->targets()->count() > 0;
    }
}
