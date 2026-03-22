<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Console\Command;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubInstall;

class GithubAppTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    /**
     * Get package providers.
     *
     * @param  Application  $app
     * @return array<int, string>
     */
    protected function getPackageProviders($app)
    {
        return [
            'Perspikapps\LaravelGithubApp\GithubAppServiceProvider',
        ];
    }

    /**
     * Test registering a GitHub app.
     *
     * @return void
     */
    public function test_register_app()
    {
        $appData = [
            'name' => 'Test GitHub App',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'webhook_secret' => 'test-webhook-secret',
            'metadata' => [
                'tenant_id' => 1,
            ],
        ];

        $app = GithubApp::registerApp($appData);

        $this->assertInstanceOf(GithubAppModel::class, $app);
        $this->assertEquals('Test GitHub App', $app->name);
        $this->assertEquals('test-client-id', $app->client_id);
        $this->assertTrue($app->is_active);
        $this->assertEquals(['tenant_id' => 1], $app->metadata);
    }

    /**
     * Test getting GitHub apps.
     *
     * @return void
     */
    public function test_get_apps()
    {
        // Create some test apps
        GithubAppModel::create([
            'name' => 'Active App',
            'client_id' => 'active-client-id',
            'client_secret' => 'active-client-secret',
            'is_active' => true,
        ]);

        GithubAppModel::create([
            'name' => 'Inactive App',
            'client_id' => 'inactive-client-id',
            'client_secret' => 'inactive-client-secret',
            'is_active' => false,
        ]);

        // Get only active apps
        $activeApps = GithubApp::getApps(true);
        $this->assertCount(1, $activeApps);
        $this->assertEquals('Active App', $activeApps->first()->name);

        // Get all apps
        $allApps = GithubApp::getApps(false);
        $this->assertCount(2, $allApps);
    }

    /**
     * Test getting installations by metadata.
     *
     * @return void
     */
    public function test_get_installations_by_metadata()
    {
        $app = GithubAppModel::create([
            'name' => 'Test App',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'is_active' => true,
        ]);

        // Create installations with different metadata
        GithubInstall::create([
            'github_app_id' => $app->id,
            'user_id' => 1,
            'installation_id' => 'install-1',
            'status' => 'active',
            'metadata' => [
                'tenant_id' => 1,
                'environment' => 'production',
            ],
        ]);

        GithubInstall::create([
            'github_app_id' => $app->id,
            'user_id' => 2,
            'installation_id' => 'install-2',
            'status' => 'active',
            'metadata' => [
                'tenant_id' => 1,
                'environment' => 'staging',
            ],
        ]);

        GithubInstall::create([
            'github_app_id' => $app->id,
            'user_id' => 3,
            'installation_id' => 'install-3',
            'status' => 'active',
            'metadata' => [
                'tenant_id' => 2,
                'environment' => 'production',
            ],
        ]);

        // Filter by tenant_id
        $tenant1Installations = GithubApp::getInstallationsByMetadata(['tenant_id' => 1]);
        $this->assertCount(2, $tenant1Installations);

        // Filter by environment
        $productionInstallations = GithubApp::getInstallationsByMetadata(['environment' => 'production']);
        $this->assertCount(2, $productionInstallations);

        // Filter by both
        $tenant1ProductionInstallations = GithubApp::getInstallationsByMetadata([
            'tenant_id' => 1,
            'environment' => 'production',
        ]);
        $this->assertCount(1, $tenant1ProductionInstallations);
    }

    /**
     * Test checking if an app is installed for a user.
     *
     * @return void
     */
    public function test_is_installed()
    {
        $app = GithubAppModel::create([
            'name' => 'Test App',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'is_active' => true,
        ]);

        // Create an installation
        GithubInstall::create([
            'github_app_id' => $app->id,
            'user_id' => 1,
            'installation_id' => 'install-1',
            'status' => 'active',
            'installed_at' => now(),
        ]);

        // Check if installed for user 1
        $this->assertTrue(GithubApp::isInstalled($app->id, 1));

        // Check if installed for user 2 (should not be)
        $this->assertFalse(GithubApp::isInstalled($app->id, 2));
    }

    /**
     * Visibility is disabled by default when no rule exists.
     */
    public function test_visibility_is_disabled_by_default_when_no_rule_exists(): void
    {
        $app = GithubAppModel::create([
            'name' => 'No Rule App',
            'client_id' => 'no-rule-app-id',
            'client_secret' => 'no-rule-secret',
        ]);

        $isVisible = GithubAppVisibility::isAppVisibleToTenant($app->id, 'SynoPkgHub', 'tenant-a');

        $this->assertFalse($isVisible);
    }

    /**
     * Visibility can be managed explicitly through enabled/disabled rules.
     */
    public function test_visibility_rules_control_access_for_related_key(): void
    {
        $enabledApp = GithubAppModel::create([
            'name' => 'Enabled App',
            'client_id' => 'enabled-app-id',
            'client_secret' => 'enabled-secret',
        ]);

        $disabledApp = GithubAppModel::create([
            'name' => 'Disabled App',
            'client_id' => 'disabled-app-id',
            'client_secret' => 'disabled-secret',
        ]);

        GithubAppVisibility::create([
            'github_app_id' => $enabledApp->id,
            'module_name' => 'SynoPkgHub',
            'related_key' => 'tenant-a',
            'is_enabled' => true,
        ]);

        GithubAppVisibility::create([
            'github_app_id' => $disabledApp->id,
            'module_name' => 'SynoPkgHub',
            'related_key' => 'tenant-a',
            'is_enabled' => false,
        ]);

        $this->assertTrue(
            GithubAppVisibility::isAppVisibleToTenant($enabledApp->id, 'SynoPkgHub', 'tenant-a')
        );

        $this->assertFalse(
            GithubAppVisibility::isAppVisibleToTenant($disabledApp->id, 'SynoPkgHub', 'tenant-a')
        );

        $visibleApps = GithubAppVisibility::getVisibleAppsForTenant('SynoPkgHub', 'tenant-a');

        $this->assertCount(1, $visibleApps);
        $this->assertSame($enabledApp->id, $visibleApps->first()->id);
    }

    /**
     * Test creating an app and enabling visibility via command.
     */
    public function test_create_app_command_with_visibility(): void
    {
        $this->artisan('github-app:create-app', [
            '--name' => 'Command App',
            '--client-id' => 'command-client-id',
            '--client-secret' => 'command-client-secret',
            '--module' => 'SynoPkgHub',
            '--tenants' => ['tenant-a'],
        ])->assertExitCode(Command::SUCCESS);

        $this->assertTrue(
            GithubAppVisibility::query()
                ->where('module_name', 'SynoPkgHub')
                ->where('related_key', 'tenant-a')
                ->where('is_enabled', true)
                ->exists()
        );
    }

    /**
     * Test enabling and disabling app visibility via CLI commands.
     */
    public function test_enable_and_disable_visibility_commands(): void
    {
        $app = GithubAppModel::create([
            'name' => 'Manage Visibility App',
            'client_id' => 'manage-visibility-client-id',
            'client_secret' => 'manage-visibility-secret',
        ]);

        $this->artisan('github-app:enable-app', [
            '--module' => 'SynoPkgHub',
            '--app-id' => $app->id,
            '--tenants' => ['tenant-b'],
        ])->assertExitCode(Command::SUCCESS);

        $this->assertTrue(
            GithubAppVisibility::query()
                ->where('github_app_id', $app->id)
                ->where('module_name', 'SynoPkgHub')
                ->where('related_key', 'tenant-b')
                ->where('is_enabled', true)
                ->exists()
        );

        $this->artisan('github-app:disable-app', [
            '--module' => 'SynoPkgHub',
            '--app-id' => $app->id,
            '--tenants' => ['tenant-b'],
        ])->assertExitCode(Command::SUCCESS);

        $this->assertTrue(
            GithubAppVisibility::query()
                ->where('github_app_id', $app->id)
                ->where('module_name', 'SynoPkgHub')
                ->where('related_key', 'tenant-b')
                ->where('is_enabled', false)
                ->exists()
        );
    }
}
