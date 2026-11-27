<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;
use Tests\TestCase;

class GithubWebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'webhook-secret';

    /**
     * Create a GitHub App with a webhook secret.
     */
    private function createApp(int $id, ?string $secret = self::SECRET): GithubApp
    {
        return GithubApp::query()->create([
            'id' => $id,
            'name' => "Test App {$id}",
            'client_id' => "client-{$id}",
            'client_secret' => "secret-{$id}",
            'webhook_secret' => $secret,
        ]);
    }

    /**
     * Create an installation linked to the app through a GitHub target.
     */
    private function createInstallation(GithubApp $app, int $id): GithubAppInstallation
    {
        GithubTarget::query()->create(['id' => 4242, 'app_id' => $app->id, 'github_target_type' => 'organization']);

        return GithubAppInstallation::query()->create(['id' => $id, 'target_id' => 4242, 'status' => 'active']);
    }

    /**
     * POST a raw JSON webhook, signed with the given secret (unsigned when null).
     */
    private function postWebhook(string $url, array $payload, array $headers, ?string $secret = self::SECRET)
    {
        $body = json_encode($payload);

        if ($secret !== null) {
            $headers['X-Hub-Signature-256'] = 'sha256='.hash_hmac('sha256', $body, $secret);
        }

        $server = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }

        return $this->call('POST', $url, [], [], [], $server, $body);
    }

    private function releasePayload(array $extra = []): array
    {
        return $extra + [
            'action' => 'published',
            'repository' => ['full_name' => 'owner/repo'],
            'release' => ['tag_name' => 'v3.0.0', 'html_url' => 'https://github.com/owner/repo/releases/tag/v3.0.0'],
        ];
    }

    private function releaseHeaders(string $delivery): array
    {
        return [
            'X-GitHub-Event' => 'release',
            'X-GitHub-Delivery' => $delivery,
            'X-GitHub-Hook-Installation-Target-ID' => '12345',
        ];
    }

    public function test_it_processes_signed_app_level_webhooks_through_the_handle_route(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(12345);

        $this->postWebhook(route('github-app.webhook', ['appId' => $app->id]), $this->releasePayload(), $this->releaseHeaders('delivery-123'))
            ->assertOk();

        Event::assertDispatched(GithubReleaseEvent::class);

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-123')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
        $this->assertSame('release', $log->event_type);
        $this->assertSame(12345, $log->target_id);
    }

    public function test_it_processes_signed_installation_level_webhooks_through_the_event_route(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(67890);

        $this->createInstallation($app, 987654);

        $this->postWebhook(route('github-app.event'), $this->releasePayload(['installation' => ['id' => 987654]]), [
            'X-GitHub-Event' => 'release',
            'X-GitHub-Delivery' => 'delivery-456',
            'X-GitHub-Hook-Installation-Target-ID' => '11111',
        ])->assertOk();

        Event::assertDispatched(GithubReleaseEvent::class);

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-456')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
        $this->assertSame(987654, $log->installation_id);
        $this->assertSame('release', $log->event_type);
        $this->assertSame(11111, $log->target_id);
    }

    public function test_it_rejects_unsigned_webhooks_on_the_handle_route(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(12345);

        $this->postWebhook(route('github-app.webhook', ['appId' => $app->id]), $this->releasePayload(), $this->releaseHeaders('d-1'), null)
            ->assertUnauthorized();

        Event::assertNotDispatched(GithubReleaseEvent::class);
    }

    public function test_it_rejects_webhooks_signed_with_the_wrong_secret(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(12345);

        $this->postWebhook(route('github-app.webhook', ['appId' => $app->id]), $this->releasePayload(), $this->releaseHeaders('d-2'), 'forged')
            ->assertUnauthorized();

        Event::assertNotDispatched(GithubReleaseEvent::class);
    }

    public function test_it_rejects_webhooks_for_apps_without_a_webhook_secret(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(12345, null);

        $this->postWebhook(route('github-app.webhook', ['appId' => $app->id]), $this->releasePayload(), $this->releaseHeaders('d-3'), null)
            ->assertUnauthorized();

        Event::assertNotDispatched(GithubReleaseEvent::class);
    }

    public function test_it_rejects_forged_events_for_unknown_installations(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(67890);
        $this->createInstallation($app, 987654);

        // Previously this fell back to the first app and skipped signature checks.
        $this->postWebhook(route('github-app.event'), $this->releasePayload(['installation' => ['id' => 1]]), $this->releaseHeaders('d-4'), null)
            ->assertUnauthorized();

        $this->postWebhook(route('github-app.event'), $this->releasePayload(['installation' => ['id' => 1]]), $this->releaseHeaders('d-5'), 'forged')
            ->assertUnauthorized();

        Event::assertNotDispatched(GithubReleaseEvent::class);
        $this->assertSame(0, GithubWebhookLog::query()->count());
    }

    public function test_it_rejects_unsigned_events_for_known_installations(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = $this->createApp(67890);
        $this->createInstallation($app, 987654);

        $this->postWebhook(route('github-app.event'), $this->releasePayload(['installation' => ['id' => 987654]]), $this->releaseHeaders('d-6'), null)
            ->assertUnauthorized();

        Event::assertNotDispatched(GithubReleaseEvent::class);
    }

    public function test_it_accepts_signed_events_for_new_installations_by_matching_the_app_secret(): void
    {
        $this->createApp(11111, 'other-secret');
        $app = $this->createApp(67890);

        $this->postWebhook(route('github-app.event'), [
            'action' => 'deleted',
            'installation' => ['id' => 555, 'app_id' => $app->id, 'account' => ['id' => 42]],
        ], [
            'X-GitHub-Event' => 'installation',
            'X-GitHub-Delivery' => 'delivery-new',
        ])->assertOk();

        $log = GithubWebhookLog::query()->where('delivery_id', 'delivery-new')->firstOrFail();

        $this->assertSame($app->id, $log->app_id);
    }
}
