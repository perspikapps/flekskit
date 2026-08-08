<?php

/**
 * GithubApp model
 *
 * @description Represents a GitHub application registration with client ID and secret.
 *              The primary key is the GitHub-assigned numeric App ID.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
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
        'visibility',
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
        static::saving(function (self $model) {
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

        // Cascade-delete all visibility records when the app is deleted.
        static::deleting(function (self $model) {
            $model->targets()->delete();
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

    public function getClientSecretMasked(): ?string
    {
        return $this->getClientSecretDecrypted() ? str_repeat('*', 5).substr($this->getClientSecretDecrypted(), -8) : null;
    }

    /**
     * Get the private key fingerprint (SHA256 hash of the DER-encoded public key extracted from the private key).
     *
     * This is used by GitHub to identify the key, and is not a hash of the private key.
     *
     * Returns null (instead of throwing) when the stored key cannot be parsed, so that
     * callers such as Filament form hydration don't turn a corrupt/invalid key into a 500.
     */
    public function getPrivateKeyFingerprint(): ?string
    {
        $privateKeyPem = null;

        try {
            $privateKeyPem = $this->getPrivateKeyDecrypted();
        } catch (\Throwable $e) {
            report($e);
        }

        if (! $privateKeyPem) {
            return null;
        }

        // Extract private key resource/object
        $privateKey = openssl_pkey_get_private($privateKeyPem);

        if ($privateKey === false) {
            report(new \InvalidArgumentException('Invalid private key provided for GithubApp #'.$this->getKey().': '.print_r(openssl_error_string(), true)));

            return null;
        }

        // Export public key details
        $keyDetails = openssl_pkey_get_details($privateKey);

        if ($keyDetails === false || ! isset($keyDetails['key'])) {
            report(new \RuntimeException('Failed to extract public key from private key for GithubApp #'.$this->getKey().': '.print_r(openssl_error_string(), true)));

            return null;
        }

        // Public key in PEM format
        $publicKeyPem = $keyDetails['key'];

        // Remove PEM headers/footers and whitespace to get DER-encoded key
        $publicKeyPem = preg_replace('/-----BEGIN PUBLIC KEY-----/', '', $publicKeyPem);
        $publicKeyPem = preg_replace('/-----END PUBLIC KEY-----/', '', $publicKeyPem);
        $publicKeyPem = str_replace(["\r", "\n", ' '], '', $publicKeyPem);
        $publicKeyDer = base64_decode($publicKeyPem);

        // SHA256 hash (binary output)
        $sha256Binary = hash('sha256', $publicKeyDer, true);

        // Base64 encode final result
        $result = base64_encode($sha256Binary);

        return 'SHA256:'.$result;
    }

    /**
     * Get the app installations (via OAuth-authorised targets).
     */
    public function installations(): HasManyThrough
    {
        return $this->hasManyThrough(
            GithubAppInstallation::class,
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
     * Get the per-tenant visibility records for this app.
     */
    public function visibilities(): HasMany
    {
        return $this->hasMany(GithubAppVisibility::class, 'github_app_id');
    }

    /**
     * Scope to apps that are explicitly enabled for the given tenant.
     *
     * Visibility is opt-in: an app with no `GithubAppVisibility` record for the tenant is hidden.
     * Only records with `enabled = true` are returned.
     *
     * @param  Model  $tenant  Any tenant model (polymorphic via getMorphClass).
     */
    public function scopeVisibleForTenant(Builder $query, Model $tenant): Builder
    {
        $visibilityTable = config('github-app.table_names.visibility_records', 'github_app_visibilities');
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        return $query->whereExists(function (\Illuminate\Database\Query\Builder $sub) use ($visibilityTable, $appsTable, $tenant) {
            $sub->select(DB::raw(1))
                ->from($visibilityTable)
                ->whereColumn("{$visibilityTable}.github_app_id", "{$appsTable}.id")
                ->where("{$visibilityTable}.tenant_type", $tenant->getMorphClass())
                ->where("{$visibilityTable}.tenant_id", $tenant->getKey())
                ->where("{$visibilityTable}.enabled", true);
        });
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
