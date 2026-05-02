<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;
use Perspikapps\LaravelGithubApp\Services\EventHandlerService;

class GithubWebhookEventHandlingTest extends TestCase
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
     * @test
     */
    public function it_maps_release_event_to_release_event_class(): void
    {
        $service = new EventHandlerService;

        $this->assertSame(ReleaseEvent::class, $service->getEventClassForName('release'));
    }

    /**
     * @test
     */
    public function it_logs_webhook_event_to_github_webhook_log_when_event_is_dispatched(): void
    {
        $app = GithubApp::create([
            'name' => 'Test App',
            'client_id' => 'client-1',
            'client_secret' => 'secret-1',
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/repo'],
            'release' => ['tag_name' => 'v1.0.0', 'html_url' => 'https://github.com/owner/repo/releases/tag/v1.0.0'],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'release', $payload, 'delivery-123');

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'delivery_id' => 'delivery-123',
            'is_blocked' => false,
        ]);
    }

    /**
     * @test
     */
    public function it_does_not_dispatch_event_when_event_type_is_blocked_for_repository(): void
    {
        Event::fake();

        $app = GithubApp::create([
            'name' => 'Test App',
            'client_id' => 'client-2',
            'client_secret' => 'secret-2',
        ]);

        GithubRepository::create([
            'app_id' => $app->id,
            'full_name' => 'owner/blocked-repo',
            'blocked_event_types' => ['release'],
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/blocked-repo'],
            'release' => ['tag_name' => 'v1.0.0', 'html_url' => 'https://github.com/owner/blocked-repo/releases/tag/v1.0.0'],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'release', $payload, 'delivery-456');

        Event::assertNotDispatched(ReleaseEvent::class);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'is_blocked' => true,
        ]);
    }

    /**
     * @test
     */
    public function it_dispatches_event_when_event_type_is_not_blocked(): void
    {
        Event::fake();

        $app = GithubApp::create([
            'name' => 'Test App',
            'client_id' => 'client-3',
            'client_secret' => 'secret-3',
        ]);

        GithubRepository::create([
            'app_id' => $app->id,
            'full_name' => 'owner/allowed-repo',
            'blocked_event_types' => ['push'],
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/allowed-repo'],
            'release' => ['tag_name' => 'v2.0.0', 'html_url' => 'https://github.com/owner/allowed-repo/releases/tag/v2.0.0'],
        ];

        $installation = GithubAppInstall::create([
            'app_id' => $app->id,
            'status' => 'active',
        ]);

        $service = new EventHandlerService;
        $service->dispatchEvent($app, $installation, 'release', $payload, 'delivery-789');

        Event::assertDispatched(ReleaseEvent::class);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'is_blocked' => false,
        ]);
    }
}
