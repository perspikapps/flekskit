<?php

/**
 * GithubTarget model
 *
 * @description Represents a GitHub user or organisation that has authorised the
 *              GitHub App via OAuth. Created during the OAuth callback (not during
 *              an installation webhook). Linked to a local team (tenant).
 *
 *              `id` is the GitHub numeric target ID (non-auto-increment) found in
 *              the `X-Github-Hook-Installation-Target-Id` webhook header and in the
 *              GitHub user/org API response.  This allows direct FK joins from
 *              `github_installations.github_target_id` and
 *              `github_repositories.github_target_id`.
 *
 *              After creation, a RefreshTargetInstallations action is dispatched
 *              automatically to pull any existing installations from the GitHub API.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Actions\RefreshTargetInstallations;

class GithubTarget extends Model
{
    /**
     * The primary key is the GitHub numeric target ID (user or org).
     * Not auto-incrementing — GitHub assigns this value.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * GitHub assigns the target ID; it is not auto-incremented by the DB.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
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
        'app_id',
        'tenant_id',
        'user_id',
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
            'id' => 'integer',
            'app_id' => 'integer',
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
     * Boot the model.
     *
     * After a GithubTarget is created (OAuth authorisation completed), automatically
     * trigger a refresh of existing GitHub App installations for this target so that
     * any pre-existing installations are immediately visible.
     */
    protected static function booted(): void
    {
        static::created(function (self $target) {
            try {
                app(RefreshTargetInstallations::class)->handle($target);
            } catch (\Throwable $e) {
                // Non-fatal: the refresh will succeed later via a manual action or webhook.
                Log::warning('RefreshTargetInstallations failed after target creation', [
                    'target_id' => $target->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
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
     * Joins via github_installations.github_target_id = github_targets.id
     */
    public function installations(): HasMany
    {
        return $this->hasMany(GithubInstallation::class, 'target_id', 'id')
            ->where('app_id', $this->app_id);
    }

    /**
     * Get the repositories accessible through this target's installations.
     * Joins via github_repositories.github_target_id = github_targets.id
     */
    public function repositories(): HasManyThrough
    {
        return $this->hasManyThrough(
            GithubRepository::class,
            GithubInstallation::class,
            'target_id', // Foreign key on installations table
            'installation_id', // Foreign key on repositories table
            'id', // Local key on targets table
            'id'  // Local key on installations table
        );
    }
}
