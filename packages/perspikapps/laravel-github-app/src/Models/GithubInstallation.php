<?php

/**
 * GithubInstallation model
 *
 * @description Represents an installation of a GitHub App for a specific user or organization.
 *              The primary key is the GitHub-assigned installation ID.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;
class GithubInstallation extends Model
{
    use SoftDeletes;

    /**
     * The primary key is the GitHub-assigned installation ID (not auto-incremented).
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
        'app_id',
        'tenant_id',
        'user_id',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'target_type',
        'target_id',
        'github_target_id',
        'target_login',
        'metadata',
        'status',
        'installed_at',
        'uninstalled_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'app_id' => 'integer',
            'github_target_id' => 'integer',
            'metadata' => 'array',
            'token_expires_at' => 'datetime',
            'installed_at' => 'datetime',
            'uninstalled_at' => 'datetime',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.installations', 'github_installations');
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

    /**
     * Get the repositories linked to this installation.
     */
    public function repositories(): HasMany
    {
        return $this->hasMany(GithubRepository::class, 'installation_id');
    }

    /**
     * Get the OAuth target record that matches this installation's GitHub account.
     */
    public function target(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GithubTarget::class, 'github_target_id', 'github_target_id')
            ->where('app_id', $this->app_id);
    }
}
