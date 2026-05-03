<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;
use Tests\TestCase;

class GithubWebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_processes_app_level_webhooks_through_the_handle_route(): void
    {
        Event::fake();

        $app = GithubApp::query()->create([
            'name' => 'Test App',
            'app_id' => '12345',
            'client_id' => 'client-4',
            'client_secret' => 'secret-4',
        ]);

        $response = $this->postJson(route('github-app.webhook', ['appId' => $app->app_id]), [
            'repository' => ['full_name' => 'owner/repo'],
            'release' => ['tag_name' => 'v3.0.0', 'html_url' => 'https://github.com/owner/repo/releases/tag/v3.0.0'],
        ], [
            'X-GitHub-Event' => 'release',
            'X-GitHub-Delivery' => 'delivery-123',
        ]);

        $response->assertOk();

        Event::assertDispatched(ReleaseEvent::class);

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-123')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
        $this->assertSame('release', $log->event_type);
        $this->assertFalse($log->is_blocked);
    }

    public function test_it_processes_installation_level_webhooks_through_the_event_route(): void
    {
        Event::fake();

        $app = GithubApp::query()->create([
            'name' => 'Test App',
            'app_id' => '67890',
            'client_id' => 'client-5',
            'client_secret' => 'secret-5',
        ]);

        GithubAppInstall::query()->create([
            'app_id' => $app->id,
            'status' => 'active',
        ]);

        $response = $this->postJson(route('github-app.event'), [
            'repository' => ['full_name' => 'owner/repo'],
            'release' => ['tag_name' => 'v4.0.0', 'html_url' => 'https://github.com/owner/repo/releases/tag/v4.0.0'],
        ], [
            'X-GitHub-Event' => 'release',
            'X-GitHub-Delivery' => 'delivery-456',
            'X-GitHub-Hook-Installation-Target-ID' => '987654',
        ]);

        $response->assertOk();

        Event::assertDispatched(ReleaseEvent::class);

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-456')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
        $this->assertNull($log->installation_id);
        $this->assertSame('release', $log->event_type);
        $this->assertFalse($log->is_blocked);
    }
}
