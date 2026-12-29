<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppManager;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

/**
 * GitHub App Visibility Command.
 *
 * Sets or unsets a single tenant's visibility for a GitHub App - the
 * opt-in gate controlling whether that tenant can see/connect the app.
 *
 * Example usage:
 *   php artisan github-app:set-visibility 12345 1
 *   php artisan github-app:set-visibility 12345 1 --off
 */
class SetGithubAppVisibilityCommand extends Command
{
    protected $signature = 'github-app:set-visibility
                            {github_app_id : The GitHub App ID}
                            {tenant_id : The tenant ID (e.g. team ID)}
                            {--off : Disable visibility instead of enabling it}';

    protected $description = 'Set or unset a single tenant\'s visibility for a GitHub App';

    public function handle(): int
    {
        $githubAppId = (int) $this->argument('github_app_id');
        $tenantId = (int) $this->argument('tenant_id');
        $enabled = ! $this->option('off');

        $app = GithubApp::find($githubAppId);

        if (! $app) {
            $this->error("GitHub App #{$githubAppId} not found.");

            return self::FAILURE;
        }

        $tenantModel = GithubAppManager::tenantModel();

        if (! $tenantModel) {
            $this->error('Teams are off, or no tenant model is configured in github-app.tenant_model.');

            return self::FAILURE;
        }

        $tenant = $tenantModel::find($tenantId);

        if (! $tenant) {
            $this->error("Tenant #{$tenantId} not found.");

            return self::FAILURE;
        }

        (new SetGithubAppVisibility)->handle($githubAppId, $tenant, $enabled);

        $this->info($enabled
            ? "Visibility enabled: {$app->name} → {$tenant->name}"
            : "Visibility disabled: {$app->name} → {$tenant->name}");

        if ($app->visibility === 'public') {
            $this->warn("{$app->name} is open to every team. This setting takes effect once the app is limited to chosen teams.");
        }

        return self::SUCCESS;
    }
}
