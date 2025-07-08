<?php

/**
 * GithubAppInstall model
 *
 * @description Represents an installation of a GitHub App for a specific user or organization.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GithubAppInstall extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'app_id',
        'user_id',
        'tenant_id',
        'install_id',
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
        return config('github-app.table_names.installs', 'github_installs');
    }

    /**
     * Get the app.
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'app_id', 'id');
    }

    /**
     * Get the user who owns this installation.
     */
    public function user(): BelongsTo
    {
        $userModel = config('filament-github-app.auth_provider_model.fqcn', config('github-app.auth_provider_model.fqcn', \App\Models\User::class));

        return $this->belongsTo($userModel, 'user_id', 'id');
    }

    /**
     * The tenant that owns the GitHub App.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant()
    {
        $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model', \App\Models\Team::class));

        return $this->belongsTo($tenantModel, 'tenant_id');
    }
}
