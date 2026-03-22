<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppConfig;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * GitHub App Setup Command
 *
 * @description Generic command to set up GitHub App configuration.
 * This command can be used by any module or application that uses the Laravel GitHub App package.
 */
class SetupGithubAppCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'github-app:setup 
                           {--module= : Module name for app visibility}
                           {--force : Force setup even if app already exists}
                           {--visibility-only : Only set up visibility rules}
                           {--sync-config : Sync all apps from config file to database}
                           {--legacy : Use legacy environment variable setup method}';

    /**
     * The console command description.
     */
    protected $description = 'Set up GitHub App configuration - sync from config file or use legacy env setup';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Setting up GitHub App configuration...');

        if ($this->option('visibility-only')) {
            return $this->setupVisibility();
        }

        if ($this->option('sync-config')) {
            $this->syncConfigToDatabase();
        } elseif ($this->option('legacy')) {
            // Legacy method using environment variables
            if (! $this->validateConfiguration()) {
                return Command::FAILURE;
            }
            $this->setupGithubApp();
        } else {
            // Default: try config sync first, fallback to legacy if no config
            if ($this->hasConfigApps()) {
                $this->info('Found apps in config file, syncing to database...');
                $this->syncConfigToDatabase();
            } else {
                $this->info('No apps found in config, using legacy environment variable setup...');
                if (! $this->validateConfiguration()) {
                    return Command::FAILURE;
                }
                $this->setupGithubApp();
            }
        }

        // Setup visibility if module is specified
        if ($this->option('module')) {
            $this->setupVisibility();
        }

        $this->newLine();
        $this->info('GitHub App setup completed successfully!');
        $this->displayNextSteps();

        return Command::SUCCESS;
    }

    /**
     * Check if there are apps configured in the config file.
     */
    protected function hasConfigApps(): bool
    {
        $appsConfig = config('github-app.app', []);

        return ! empty($appsConfig);
    }

    /**
     * Sync GitHub App configurations from config file to database.
     */
    protected function syncConfigToDatabase(): void
    {
        $action = new SyncGithubAppConfig;
        $action->handle($this);
    }

    /**
     * Set up the GitHub App record.
     */
    protected function setupGithubApp(): void
    {
        $this->info('Setting up GitHub App...');

        $appConfig = config('github-app.app');
        if (empty($appConfig)) {
            $this->error('No GitHub App configuration found in config/github-app.php');

            return;
        }

        // Use the first configured app or ask user to specify
        $appKey = array_key_first($appConfig);
        $config = $appConfig[$appKey];

        $clientId = config('github-app.client_id');
        if (! $clientId) {
            $this->error('GITHUB_CLIENT_ID environment variable is required');

            return;
        }

        $existingApp = GithubApp::where('client_id', $clientId)->first();

        if ($existingApp && ! $this->option('force')) {
            $this->info("GitHub App '{$existingApp->name}' already exists. Use --force to update.");

            return;
        }

        $githubApp = GithubApp::updateOrCreate(
            ['client_id' => $clientId],
            [
                'name' => $config['name'] ?? $appKey,
                'client_secret' => config('github-app.client_secret'),
                'private_key' => config('github-app.private_key'),
                'webhook_secret' => config('github-app.webhook_secret'),
                'permissions' => $config['permissions'] ?? [],
                'events' => $config['events'] ?? [],
                'metadata' => [
                    'created_via_command' => true,
                    'setup_date' => now()->toISOString(),
                ],
            ]
        );

        $this->info("GitHub App '{$githubApp->name}' configured successfully!");
    }

    /**
     * Set up visibility rules for a module.
     */
    protected function setupVisibility(): int
    {
        $moduleName = $this->option('module');

        if (! $moduleName) {
            $this->error('Module name is required for visibility setup. Use --module=ModuleName');

            return Command::FAILURE;
        }

        $this->info("Setting up visibility rules for module: {$moduleName}");

        // Find the GitHub App
        $githubApp = GithubApp::first();
        if (! $githubApp) {
            $this->error('No GitHub App found. Please run setup without --visibility-only first.');

            return Command::FAILURE;
        }

        // Get tenant model class from config
        $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model'));

        if ($tenantModel && class_exists($tenantModel)) {
            // Set up visibility for all existing tenants
            $tenants = $tenantModel::all();
            $relatedKeyField = config('github-app.visibility.related_key_field', 'name');

            foreach ($tenants as $tenant) {
                $relatedKey = data_get($tenant, $relatedKeyField);

                if (blank($relatedKey)) {
                    continue;
                }

                GithubAppVisibility::updateOrCreate(
                    [
                        'github_app_id' => $githubApp->id,
                        'module_name' => $moduleName,
                        'related_key' => $relatedKey,
                    ],
                    [
                        'is_enabled' => true,
                        'metadata' => [
                            'setup_via_command' => true,
                            'setup_date' => now()->toISOString(),
                        ],
                    ]
                );
            }

            $this->info("Visibility rules configured for {$tenants->count()} tenants");
        } else {
            $this->warn('No tenant model configured or found. Skipping tenant-specific visibility setup.');
        }

        return Command::SUCCESS;
    }

    /**
     * Validate the GitHub App configuration.
     */
    protected function validateConfiguration(): bool
    {
        $errors = [];

        if (! config('github-app.client_id')) {
            $errors[] = 'GITHUB_CLIENT_ID environment variable is not set';
        }

        if (! config('github-app.client_secret')) {
            $errors[] = 'GITHUB_CLIENT_SECRET environment variable is not set';
        }

        if (! config('github-app.app_id')) {
            $errors[] = 'GITHUB_APP_ID environment variable is not set';
        }

        if (! empty($errors)) {
            $this->error('Configuration validation failed:');
            foreach ($errors as $error) {
                $this->line("   • {$error}");
            }
            $this->newLine();
            $this->info('Please set the required environment variables in your .env file:');
            $this->line('   GITHUB_APP_ID=your_github_app_id');
            $this->line('   GITHUB_CLIENT_ID=your_github_client_id');
            $this->line('   GITHUB_CLIENT_SECRET=your_github_client_secret');
            $this->line('   GITHUB_APP_WEBHOOK_SECRET=your_webhook_secret');
            $this->line('   GITHUB_APP_PRIVATE_KEY="-----BEGIN RSA PRIVATE KEY-----..."');

            return false;
        }

        return true;
    }

    /**
     * Display next steps after successful setup.
     */
    protected function displayNextSteps(): void
    {
        $this->info('Next steps:');
        $this->line('   1. Configure your GitHub App in the GitHub Developer Settings');
        $this->line('   2. Set up webhooks pointing to your application');
        $this->line('   3. Install the app on your repositories');
        $this->newLine();
        $this->info('Useful commands:');
        $this->line('   • php artisan github-app:setup                          # Auto-detect and sync from config or env');
        $this->line('   • php artisan github-app:setup --sync-config            # Force sync from config file');
        $this->line('   • php artisan github-app:setup --legacy                 # Force legacy env setup');
        $this->line('   • php artisan github-app:setup --module=YourModule      # Setup for specific module');
        $this->line('   • php artisan github-app:setup --visibility-only        # Update visibility only');
        $this->line('   • php artisan github-app:setup --force                  # Force re-setup');
    }
}
