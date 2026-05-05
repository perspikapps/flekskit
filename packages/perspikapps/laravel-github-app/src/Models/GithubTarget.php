<?php

/**
 * GithubTarget model
 *
 * @description Represents a GitHub user or organisation that has authorised the
 *              GitHub App via OAuth. Created during the OAuth callback (not during
 *              an installation webhook). Linked to a local team (tenant).
 *
 *              The `github_target_id` field stores the GitHub numeric ID found in
 *              the `X-Github-Hook-Installation-Target-Id` webhook header, which
 *              allows incoming webhooks to be scoped to the correct tenant.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;

class GithubTarget extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'app_id',
        'tenant_id',
        'user_id',
        'github_target_id',
        'github_target_type',
        'github_target_login',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'app_id' => 'integer',
            'github_target_id' => 'integer',
            'metadata' => 'array',
            'token_expires_at' => 'datetime',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.targets', 'github_targets');
    }

    /**
     * Encrypt sensitive tokens before saving.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (self $model) {
            if ($model->isDirty('access_token') && $model->access_token) {
                $model->access_token = Crypt::encryptString($model->access_token);
            }

            if ($model->isDirty('refresh_token') && $model->refresh_token) {
                $model->refresh_token = Crypt::encryptString($model->refresh_token);
            }
        });
    }

    /**
     * Get the decrypted access token.
     */
    public function getAccessTokenDecrypted(): ?string
    {
        return $this->access_token ? Crypt::decryptString($this->access_token) : null;
    }

    /**
     * Get the GitHub App that this target authorised.
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'app_id');
    }

    /**
     * Get the local user who performed the OAuth flow.
     */
    public function user(): BelongsTo
    {
        $userModel = Config::get('auth.providers.users.model', User::class);

        return $this->belongsTo($userModel, 'user_id');
    }

    /**
     * Get the tenant (team) this target belongs to.
     */
    public function tenant(): BelongsTo
    {
        $tenantModel = config('github-app.tenant_model', Team::class);

        return $this->belongsTo($tenantModel, 'tenant_id');
    }

    /**
     * Get the installations associated with this target.
     */
    public function installations(): HasMany
    {
        return $this->hasMany(GithubInstallation::class, 'github_target_id', 'github_target_id')
            ->where('app_id', $this->app_id);
    }
}
