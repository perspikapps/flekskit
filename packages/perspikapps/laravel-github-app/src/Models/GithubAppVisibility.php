<?php

/**
 * GithubAppVisibility model
 *
 * @description Pivot model between GithubApp and modules, controlling which GitHub Apps
 * are available for installation in specific tenants when modules are enabled.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class GithubAppVisibility extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'github_app_visibilities';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'github_app_id',
        'module_name',
        'related_key',
        'is_enabled',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_enabled' => 'boolean',
        'metadata' => 'array',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('filament-github-app.visibility.table_name', config('github-app.table_names.visibilities', 'github_app_visibilities'));
    }

    /**
     * Get the GitHub App.
     */
    public function githubApp(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'github_app_id');
    }

    /**
     * Get the tenant that this visibility rule applies to.
     */
    public function tenant(): BelongsTo
    {
        $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model', Team::class));
        $keyField = config('github-app.visibility.related_key_field', 'name');

        return $this->belongsTo($tenantModel, 'related_key', $keyField);
    }

    /**
     * Check if a GitHub App is visible to a specific tenant for a specific module.
     */
    public static function isAppVisibleToTenant(int $githubAppId, string $moduleName, int|string|null $tenant = null): bool
    {
        $relatedKey = static::resolveRelatedKey($tenant);

        if (blank($relatedKey)) {
            return false;
        }

        return static::where('github_app_id', $githubAppId)
            ->where('module_name', $moduleName)
            ->where('related_key', $relatedKey)
            ->where('is_enabled', true)
            ->exists();
    }

    /**
     * Get all GitHub Apps visible to a tenant for a specific module.
     *
     * @return Collection
     */
    public static function getVisibleAppsForTenant(string $moduleName, int|string|null $tenant = null)
    {
        $relatedKey = static::resolveRelatedKey($tenant);

        if (blank($relatedKey)) {
            return GithubApp::query()->whereRaw('1 = 0')->get();
        }

        $tableName = config('filament-github-app.visibility.table_name', config('github-app.table_names.visibilities', 'github_app_visibilities'));

        return GithubApp::whereIn('id', function ($query) use ($moduleName, $relatedKey, $tableName) {
            $query->select('github_app_id')
                ->from($tableName)
                ->where('module_name', $moduleName)
                ->where('related_key', $relatedKey)
                ->where('is_enabled', true);
        })->get();
    }

    private static function resolveRelatedKey(int|string|null $tenant): ?string
    {
        if (is_string($tenant)) {
            return $tenant;
        }

        if ($tenant === null) {
            return null;
        }

        $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model', Team::class));
        $keyField = config('github-app.visibility.related_key_field', 'name');

        if (! $tenantModel || ! class_exists($tenantModel)) {
            return null;
        }

        $value = DB::table((new $tenantModel)->getTable())
            ->where('id', $tenant)
            ->value($keyField);

        return is_scalar($value) ? (string) $value : null;
    }
}
