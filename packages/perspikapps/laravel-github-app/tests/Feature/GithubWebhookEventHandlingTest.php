<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Services\EventHandlerService;
use Tests\TestCase;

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
            'id' => 40001,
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
    public function it_does_not_dispatch_event_when_event_type_is_not_in_allowed_list(): void
    {
        // Fake only the specific event class, not WebhookReceivedEvent
        // so the WebhookLogListener can still write the DB record
        Event::fake([ReleaseEvent::class]);

        $app = GithubApp::create([
            'id' => 40002,
            'name' => 'Test App',
            'client_id' => 'client-2',
            'client_secret' => 'secret-2',
        ]);

        GithubRepository::create([
            'app_id' => $app->id,
            'full_name' => 'owner/allowed-repo',
            'allowed_event_types' => ['push'],  // only push is allowed; release is blocked
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/allowed-repo'],
            'release' => ['tag_name' => 'v1.0.0', 'html_url' => 'https://github.com/owner/allowed-repo/releases/tag/v1.0.0'],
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
    public function it_dispatches_event_when_event_type_is_in_allowed_list(): void
    {
        // Fake only the specific event class, not WebhookReceivedEvent
        Event::fake([ReleaseEvent::class]);

        $app = GithubApp::create([
            'id' => 40003,
            'name' => 'Test App',
            'client_id' => 'client-3',
            'client_secret' => 'secret-3',
        ]);

        GithubRepository::create([
            'app_id' => $app->id,
            'full_name' => 'owner/allowed-repo',
            'allowed_event_types' => ['release', 'push'],  // release is in the allowlist
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/allowed-repo'],
            'release' => ['tag_name' => 'v2.0.0', 'html_url' => 'https://github.com/owner/allowed-repo/releases/tag/v2.0.0'],
        ];

        $installation = GithubInstallation::create([
            'id' => 5001,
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

    /**
     * @test
     */
    public function it_dispatches_event_when_allowed_event_types_is_empty(): void
    {
        // Fake only the specific event class, not WebhookReceivedEvent
        Event::fake([ReleaseEvent::class]);

        $app = GithubApp::create([
            'id' => 40004,
            'name' => 'Test App',
            'client_id' => 'client-4',
            'client_secret' => 'secret-4',
        ]);

        GithubRepository::create([
            'app_id' => $app->id,
            'full_name' => 'owner/open-repo',
            'allowed_event_types' => null,  // null = all events allowed
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/open-repo'],
            'release' => ['tag_name' => 'v3.0.0', 'html_url' => 'https://github.com/owner/open-repo/releases/tag/v3.0.0'],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'release', $payload, 'delivery-999');

        Event::assertDispatched(ReleaseEvent::class);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'is_blocked' => false,
        ]);
    }
}
