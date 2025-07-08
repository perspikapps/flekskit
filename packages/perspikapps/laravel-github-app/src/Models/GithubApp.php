<?php

/**
 * GithubApp model
 *
 * @description Represents a GitHub application registration with client ID and secret.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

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
        'permissions',
        'events',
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
        'permissions' => 'array',
        'events' => 'array',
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
     * Get the permissions for this GitHub App.
     *
     * @return array<string, string>
     */
    public function getPermissions(): array
    {
        return $this->permissions ?? [];
    }

    /**
     * Get the events this GitHub App subscribes to.
     *
     * @return array<string>
     */
    public function getEvents(): array
    {
        return $this->events ?? [];
    }

    /**
     * Check if the app has a specific permission.
     */
    public function hasPermission(string $permission, ?string $level = null): bool
    {
        $permissions = $this->getPermissions();

        if (! isset($permissions[$permission])) {
            return false;
        }

        if ($level === null) {
            return true;
        }

        return $permissions[$permission] === $level;
    }

    /**
     * Check if the app subscribes to a specific event.
     */
    public function subscribesToEvent(string $event): bool
    {
        return in_array($event, $this->getEvents());
    }

    /**
     * Update permissions for this app.
     *
     * @param  array<string, string>  $permissions
     */
    public function updatePermissions(array $permissions): self
    {
        $this->permissions = $permissions;

        return $this;
    }

    /**
     * Update events for this app.
     *
     * @param  array<string>  $events
     */
    public function updateEvents(array $events): self
    {
        $this->events = $events;

        return $this;
    }

    /**
     * Get the app installations.
     */
    public function installs(): HasMany
    {
        return $this->hasMany(GithubAppInstall::class, 'app_id');
    }

    /**
     * Get the visibility rules for this app.
     */
    public function visibilities(): HasMany
    {
        return $this->hasMany(GithubAppVisibility::class, 'github_app_id');
    }

    /**
     * Check if this app is visible to a specific tenant for a specific module.
     */
    public function isVisibleToTenant(string $moduleName, ?int $tenantId = null): bool
    {
        return GithubAppVisibility::isAppVisibleToTenant($this->id, $moduleName, $tenantId);
    }

    /**
     * Get installations for a specific tenant.
     */
    public function installsForTenant(?int $tenantId = null): HasMany
    {
        return $this->installs()->where('tenant_id', $tenantId);
    }

    /**
     * Determine if the app is active (has at least one installation).
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->installs()->count() > 0;
    }

    /**
     * Ensure this GitHub app is visible to a specific module.
     *
     * @param  string  $moduleName  The module name
     * @param  string|null  $relatedKey  The related key (typically the config key). If null, uses module name
     * @param  bool  $isEnabled  Whether the visibility should be enabled
     */
    public function ensureVisibility(string $moduleName, ?string $relatedKey = null, bool $isEnabled = true): GithubAppVisibility
    {
        $relatedKey = $relatedKey ?? $moduleName;

        return GithubAppVisibility::updateOrCreate(
            [
                'github_app_id' => $this->id,
                'module_name' => $moduleName,
                'related_key' => $relatedKey,
            ],
            [
                'is_enabled' => $isEnabled,
                'metadata' => [
                    'auto_registered' => true,
                    'registered_at' => now()->toISOString(),
                ],
            ]
        );
    }
}
