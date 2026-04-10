<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Orchestra\Testbench\TestCase;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppConfig;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class SyncGithubAppConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            'Perspikapps\LaravelGithubApp\GithubAppServiceProvider',
        ];
    }

    private function configureApp(string $key = 'test-app', array $overrides = []): void
    {
        Config::set('github-app.app', [
            $key => array_merge([
                'name' => 'Test App',
                'client_id' => 'test-client-id',
                'client_secret' => 'test-client-secret',
            ], $overrides),
        ]);
    }

    /**
     * A non-existent app is created on first sync and gets synced status.
     */
    public function test_creates_new_app_with_synced_status(): void
    {
        $this->configureApp();

        $results = (new SyncGithubAppConfig)->handle();

        $this->assertEquals(1, $results['created']);
        $this->assertEquals(0, $results['skipped']);

        $app = GithubApp::where('client_id', 'test-client-id')->first();
        $this->assertNotNull($app);
        $this->assertEquals(SyncStatus::Synced, $app->sync_status);
    }

    /**
     * An app with synced status is updated on sync.
     */
    public function test_updates_synced_app(): void
    {
        GithubApp::create([
            'name' => 'Old Name',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'sync_status' => SyncStatus::Synced->value,
        ]);

        $this->configureApp(overrides: ['name' => 'New Name']);

        $results = (new SyncGithubAppConfig)->handle();

        $this->assertEquals(1, $results['updated']);
        $this->assertEquals(0, $results['skipped']);
        $this->assertEquals('New Name', GithubApp::where('client_id', 'test-client-id')->value('name'));
    }

    /**
     * An app with overwritten status is skipped (without --force).
     */
    public function test_skips_overwritten_app(): void
    {
        GithubApp::create([
            'name' => 'Admin Edited',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'sync_status' => SyncStatus::Overwritten->value,
        ]);

        $this->configureApp(overrides: ['name' => 'Config Name']);

        $results = (new SyncGithubAppConfig)->handle();

        $this->assertEquals(1, $results['skipped']);
        $this->assertEquals(0, $results['updated']);
        $this->assertEquals('overwritten', $results['apps'][0]['reason']);
        // Name must remain the admin-edited value
        $this->assertEquals('Admin Edited', GithubApp::where('client_id', 'test-client-id')->value('name'));
    }

    /**
     * An app with null status (manually created) is skipped (without --force).
     */
    public function test_skips_manually_created_app(): void
    {
        GithubApp::create([
            'name' => 'Manual App',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            // sync_status intentionally left null
        ]);

        $this->configureApp(overrides: ['name' => 'Config Name']);

        $results = (new SyncGithubAppConfig)->handle();

        $this->assertEquals(1, $results['skipped']);
        $this->assertEquals(0, $results['updated']);
        $this->assertEquals('manual', $results['apps'][0]['reason']);
        // Name must remain the manually-set value
        $this->assertEquals('Manual App', GithubApp::where('client_id', 'test-client-id')->value('name'));
    }

    /**
     * With --force, even overwritten apps are re-synced.
     */
    public function test_force_syncs_overwritten_app(): void
    {
        GithubApp::create([
            'name' => 'Admin Edited',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'sync_status' => SyncStatus::Overwritten->value,
        ]);

        $this->configureApp(overrides: ['name' => 'Config Name']);

        $results = (new SyncGithubAppConfig)->handle(force: true);

        $this->assertEquals(1, $results['updated']);
        $this->assertEquals(0, $results['skipped']);
        $this->assertEquals(SyncStatus::Synced, GithubApp::where('client_id', 'test-client-id')->first()->sync_status);
    }

    /**
     * With --force, even manually-created apps are re-synced.
     */
    public function test_force_syncs_manually_created_app(): void
    {
        GithubApp::create([
            'name' => 'Manual App',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            // sync_status intentionally left null
        ]);

        $this->configureApp(overrides: ['name' => 'Config Name']);

        $results = (new SyncGithubAppConfig)->handle(force: true);

        $this->assertEquals(1, $results['updated']);
        $this->assertEquals(0, $results['skipped']);
        $this->assertEquals(SyncStatus::Synced, GithubApp::where('client_id', 'test-client-id')->first()->sync_status);
    }

    /**
     * Passing a clientId filter only syncs the matching app, leaving others untouched.
     */
    public function test_client_id_filter_scopes_sync_to_single_app(): void
    {
        // Two apps in config
        Config::set('github-app.app', [
            'app-one' => [
                'name' => 'App One',
                'client_id' => 'client-one',
                'client_secret' => 'secret-one',
            ],
            'app-two' => [
                'name' => 'App Two',
                'client_id' => 'client-two',
                'client_secret' => 'secret-two',
            ],
        ]);

        $results = (new SyncGithubAppConfig)->handle(clientId: 'client-one');

        $this->assertEquals(1, $results['total']);
        $this->assertEquals(1, $results['created']);
        $this->assertNotNull(GithubApp::where('client_id', 'client-one')->first());
        $this->assertNull(GithubApp::where('client_id', 'client-two')->first());
    }
}
