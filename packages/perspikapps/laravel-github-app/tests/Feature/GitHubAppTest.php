<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use PHPUnit\Framework\TestCase;

class GithubAppTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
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
            'id' => 11111,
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
        $this->assertEquals(11111, $app->id);
        $this->assertEquals('Test GitHub App', $app->name);
        $this->assertEquals('test-client-id', $app->client_id);
        $this->assertEquals(['tenant_id' => 1], $app->metadata);
    }

    /**
     * Test that the GitHub App ID is the primary key (id).
     *
     * @return void
     */
    public function test_register_app_with_numeric_app_id()
    {
        $app = GithubApp::registerApp([
            'id' => 12345,
            'name' => 'App With App ID',
            'client_id' => 'Iv1.xxxxxxxxxxxx',
            'client_secret' => 'test-client-secret',
        ]);

        $this->assertInstanceOf(GithubAppModel::class, $app);
        $this->assertEquals(12345, $app->id);
        $this->assertEquals('Iv1.xxxxxxxxxxxx', $app->client_id);
        // id (GitHub App ID) and client_id must be different
        $this->assertNotEquals($app->id, $app->client_id);
    }

    /**
     * Test that GetAuthorizationUrl uses client_id (not the numeric app id) in the OAuth URL.
     *
     * @return void
     */
    public function test_get_authorization_url_uses_client_id()
    {
        $app = GithubAppModel::create([
            'id' => 99999,
            'name' => 'OAuth App',
            'client_id' => 'Iv1.my_oauth_client_id',
            'client_secret' => 'secret',
        ]);

        $action = new GetAuthorizationUrl;
        $url = $action->handle($app->id);

        $parsedUrl = parse_url($url);
        parse_str($parsedUrl['query'] ?? '', $queryParams);

        // The OAuth URL must use client_id, NOT the numeric app id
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
            'id' => 77777,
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
            'id' => 10001,
            'name' => 'Active App',
            'client_id' => 'active-client-id',
            'client_secret' => 'active-client-secret',
            'is_active' => true,
        ]);

        GithubAppModel::create([
            'id' => 10002,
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
            'id' => 20001,
            'name' => 'Test App',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'is_active' => true,
        ]);

        // Create installations with different metadata
        GithubAppInstallation::create([
            'id' => 1001,
            'status' => 'active',
            'metadata' => [
                'tenant_id' => 1,
                'environment' => 'production',
            ],
        ]);

        GithubAppInstallation::create([
            'id' => 1002,
            'status' => 'active',
            'metadata' => [
                'tenant_id' => 1,
                'environment' => 'staging',
            ],
        ]);

        GithubAppInstallation::create([
            'id' => 1003,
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
     * Test checking if an app is installed.
     *
     * @return void
     */
    public function test_is_installed()
    {
        $app = GithubAppModel::create([
            'id' => 30001,
            'name' => 'Test App',
            'client_id' => 'test-client-id-30001',
            'client_secret' => 'test-client-secret',
            'is_active' => true,
        ]);

        // Create a target linked to the app
        GithubTarget::create([
            'id' => 9001,
            'app_id' => $app->id,
        ]);

        // Create an installation linked to the target
        GithubAppInstallation::create([
            'id' => 2001,
            'target_id' => 9001,
            'status' => 'active',
            'installed_at' => now(),
        ]);

        // An active installation exists for this app
        $this->assertTrue(GithubApp::isInstalled($app->id));

        // A different app has no installations
        $this->assertFalse(GithubApp::isInstalled(99999));
    }

    /**
     * Test that a corrupt/invalid stored private key does not crash fingerprint resolution.
     *
     * @return void
     */
    public function test_get_private_key_fingerprint_returns_null_for_invalid_key()
    {
        $app = GithubAppModel::create([
            'id' => 40001,
            'name' => 'Invalid Key App',
            'client_id' => 'test-client-id-40001',
            'client_secret' => 'test-client-secret',
            'private_key' => 'not-a-valid-pem-key',
        ]);

        $this->assertNull($app->getPrivateKeyFingerprint());
    }
}
