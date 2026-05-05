<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;
use Tests\TestCase;

class GithubWebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_processes_app_level_webhooks_through_the_handle_route(): void
    {
        Event::fake([ReleaseEvent::class]);

        $app = GithubApp::query()->create([
            'id' => 12345,
            'name' => 'Test App',
            'client_id' => 'client-4',
            'client_secret' => 'secret-4',
        ]);

        $response = $this->postJson(route('github-app.webhook', ['appId' => $app->id]), [
            'repository' => ['full_name' => 'owner/repo'],
            'release' => ['tag_name' => 'v3.0.0', 'html_url' => 'https://github.com/owner/repo/releases/tag/v3.0.0'],
        ], [
            'X-GitHub-Event' => 'release',
            'X-GitHub-Delivery' => 'delivery-123',
            'X-GitHub-Hook-Installation-Target-ID' => '12345',
        ]);

        $response->assertOk();

        Event::assertDispatched(ReleaseEvent::class);

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-123')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
        $this->assertSame('release', $log->event_type);
        $this->assertSame(12345, $log->target_id);
    }

    public function test_it_processes_installation_level_webhooks_through_the_event_route(): void
    {
        Event::fake([ReleaseEvent::class]);

        $app = GithubApp::query()->create([
            'id' => 67890,
            'name' => 'Test App',
            'client_id' => 'client-5',
            'client_secret' => 'secret-5',
        ]);

        GithubInstallation::query()->create([
            'id' => 987654,
            'app_id' => $app->id,
            'status' => 'active',
        ]);

        // GitHub sends the installation ID inside the payload for installation-level webhooks
        $response = $this->postJson(route('github-app.event'), [
            'installation' => ['id' => 987654],
            'repository' => ['full_name' => 'owner/repo'],
            'release' => ['tag_name' => 'v4.0.0', 'html_url' => 'https://github.com/owner/repo/releases/tag/v4.0.0'],
        ], [
            'X-GitHub-Event' => 'release',
            'X-GitHub-Delivery' => 'delivery-456',
            'X-GitHub-Hook-Installation-Target-ID' => '11111',
        ]);

        $response->assertOk();

        Event::assertDispatched(ReleaseEvent::class);

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-456')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
        $this->assertSame(987654, $log->installation_id);
        $this->assertSame('release', $log->event_type);
        $this->assertSame(11111, $log->target_id);
    }
}
