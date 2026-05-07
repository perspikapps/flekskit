<?php

/**
 * GithubAppInstall model
 *
 * @description Represents an installation of a GitHub App for a specific user or organization.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;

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
        'tenant_id',
        'user_id',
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
     * Get the user that created this installation.
     */
    public function user(): BelongsTo
    {
        $userModel = Config::get('auth.providers.users.model', User::class);

        return $this->belongsTo($userModel, 'user_id', 'id');
    }

    /**
     * Get the webhook logs for this installation.
     */
    public function webhookLogs(): HasMany
    {
        return $this->hasMany(GithubWebhookLog::class, 'installation_id');
    }
}
