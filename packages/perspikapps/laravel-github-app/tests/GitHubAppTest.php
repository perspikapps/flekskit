<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Orchestra\Testbench\TestCase;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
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
     * Test that app_id can be stored and retrieved separately from client_id.
     *
     * @return void
     */
    public function test_register_app_with_numeric_app_id()
    {
        $app = GithubApp::registerApp([
            'name' => 'App With App ID',
            'app_id' => '12345',
            'client_id' => 'Iv1.xxxxxxxxxxxx',
            'client_secret' => 'test-client-secret',
        ]);

        $this->assertInstanceOf(GithubAppModel::class, $app);
        $this->assertEquals('12345', $app->app_id);
        $this->assertEquals('Iv1.xxxxxxxxxxxx', $app->client_id);
        $this->assertNotEquals($app->app_id, $app->client_id);
    }

    /**
     * Test that GetAuthorizationUrl uses client_id (not app_id) in the OAuth URL.
     *
     * @return void
     */
    public function test_get_authorization_url_uses_client_id()
    {
        $app = GithubAppModel::create([
            'name' => 'OAuth App',
            'app_id' => '99999',
            'client_id' => 'Iv1.my_oauth_client_id',
            'client_secret' => 'secret',
        ]);

        $action = new GetAuthorizationUrl;
        $url = $action->handle($app->id);

        $parsedUrl = parse_url($url);
        parse_str($parsedUrl['query'] ?? '', $queryParams);

        // The OAuth URL must use client_id, NOT the numeric app_id
        $this->assertEquals('Iv1.my_oauth_client_id', $queryParams['client_id']);
        $this->assertNotEquals('99999', $queryParams['client_id']);
    }

    /**
     * Test that GetAuthorizationUrl stores state in session for callback verification.
     *
     * @return void
     */
    public function test_get_authorization_url_stores_state_in_session()
    {
        $app = GithubAppModel::create([
            'name' => 'State Test App',
            'client_id' => 'Iv1.state_test_client',
            'client_secret' => 'secret',
        ]);

        $action = new GetAuthorizationUrl;
        $url = $action->handle($app->id);

        $parsedUrl = parse_url($url);
        parse_str($parsedUrl['query'] ?? '', $queryParams);

        $state = $queryParams['state'];
        $this->assertNotEmpty($state);

        // The state should be stored in session
        $sessionKey = "github_app_registration_token:{$state}";
        $stored = Session::get($sessionKey);
        $this->assertNotNull($stored);
        $this->assertEquals($app->id, $stored['app_id']);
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
}
