<?php

namespace Perspikapps\LaravelGithubApp\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Perspikapps\LaravelGithubApp\Events\GithubRepositoriesEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Perspikapps\LaravelGithubApp\Services\EventHandlerService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GithubWebhookEventHandlingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_maps_release_event_to_release_event_class(): void
    {
        $service = new EventHandlerService;

        $this->assertSame(GithubReleaseEvent::class, $service->getEventClassForName('release'));
    }

    #[Test]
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
        ]);
    }

    /**
     * The event-blocking feature has been removed. All received webhooks are now
     * unconditionally dispatched regardless of `allowed_event_types` on a repository.
     */
    #[Test]
    public function it_always_dispatches_event_regardless_of_allowed_event_types(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = GithubApp::create([
            'id' => 40002,
            'name' => 'Test App',
            'client_id' => 'client-2',
            'client_secret' => 'secret-2',
        ]);

        GithubRepository::create([
            'full_name' => 'owner/restricted-repo',
            'allowed_event_types' => ['push'],  // push only — but blocking is removed
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/restricted-repo'],
            'release' => ['tag_name' => 'v1.0.0', 'html_url' => 'https://github.com/owner/restricted-repo/releases/tag/v1.0.0'],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'release', $payload, 'delivery-456');

        // Event is dispatched unconditionally now
        Event::assertDispatched(GithubReleaseEvent::class);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'delivery_id' => 'delivery-456',
        ]);
    }

    #[Test]
    public function it_dispatches_event_when_event_type_is_in_allowed_list(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = GithubApp::create([
            'id' => 40003,
            'name' => 'Test App',
            'client_id' => 'client-3',
            'client_secret' => 'secret-3',
        ]);

        GithubRepository::create([
            'full_name' => 'owner/allowed-repo',
            'allowed_event_types' => ['release', 'push'],
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/allowed-repo'],
            'release' => ['tag_name' => 'v2.0.0', 'html_url' => 'https://github.com/owner/allowed-repo/releases/tag/v2.0.0'],
        ];

        $installation = GithubAppInstallation::create([
            'id' => 5001,
            'status' => 'active',
        ]);

        $service = new EventHandlerService;
        $service->dispatchEvent($app, $installation, 'release', $payload, 'delivery-789');

        Event::assertDispatched(GithubReleaseEvent::class);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'delivery_id' => 'delivery-789',
        ]);
    }

    #[Test]
    public function it_dispatches_event_when_allowed_event_types_is_empty(): void
    {
        Event::fake([GithubReleaseEvent::class]);

        $app = GithubApp::create([
            'id' => 40004,
            'name' => 'Test App',
            'client_id' => 'client-4',
            'client_secret' => 'secret-4',
        ]);

        GithubRepository::create([
            'full_name' => 'owner/open-repo',
            'allowed_event_types' => null,
        ]);

        $payload = [
            'repository' => ['full_name' => 'owner/open-repo'],
            'release' => ['tag_name' => 'v3.0.0', 'html_url' => 'https://github.com/owner/open-repo/releases/tag/v3.0.0'],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'release', $payload, 'delivery-999');

        Event::assertDispatched(GithubReleaseEvent::class);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'delivery_id' => 'delivery-999',
        ]);
    }

    #[Test]
    public function it_stores_action_and_target_id_in_webhook_log(): void
    {
        $app = GithubApp::create([
            'id' => 40005,
            'name' => 'Test App',
            'client_id' => 'client-5',
            'client_secret' => 'secret-5',
        ]);

        $payload = [
            'action' => 'published',
            'release' => ['tag_name' => 'v4.0.0'],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'release', $payload, 'delivery-act', targetId: 9999);

        $this->assertDatabaseHas('github_webhook_logs', [
            'app_id' => $app->id,
            'event_type' => 'release',
            'action' => 'published',
            'target_id' => 9999,
        ]);
    }

    #[Test]
    public function it_maps_installation_repositories_event_to_its_event_class(): void
    {
        $service = new EventHandlerService;

        $this->assertSame(
            GithubRepositoriesEvent::class,
            $service->getEventClassForName('installation_repositories')
        );
    }

    #[Test]
    public function it_dispatches_installation_repositories_event_on_webhook(): void
    {
        Event::fake([GithubRepositoriesEvent::class]);

        $app = GithubApp::create([
            'id' => 40010,
            'name' => 'Test App',
            'client_id' => 'client-10',
            'client_secret' => 'secret-10',
        ]);

        GithubTarget::create(['id' => 777, 'app_id' => $app->id]);

        $installation = GithubAppInstallation::create([
            'id' => 6001,
            'status' => 'active',
            'target_id' => 777,
        ]);

        $payload = [
            'action' => 'added',
            'installation' => ['id' => $installation->id],
            'repositories_added' => [
                ['full_name' => 'org/new-repo', 'name' => 'new-repo'],
            ],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, $installation, 'installation_repositories', $payload, 'delivery-ir-01');

        Event::assertDispatched(GithubRepositoriesEvent::class);
    }

    #[Test]
    public function it_creates_repositories_when_installation_repositories_added_is_handled(): void
    {
        $app = GithubApp::create([
            'id' => 40020,
            'name' => 'Repo App',
            'client_id' => 'client-20',
            'client_secret' => 'secret-20',
        ]);

        GithubTarget::create(['id' => 888, 'app_id' => $app->id]);

        $installation = GithubAppInstallation::create([
            'id' => 7001,
            'status' => 'active',
            'target_id' => 888,
        ]);

        $payload = [
            'action' => 'added',
            'installation' => ['id' => $installation->id],
            'repositories_added' => [
                ['full_name' => 'org/added-repo', 'name' => 'added-repo'],
            ],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, $installation, 'installation_repositories', $payload, 'delivery-ir-02');

        $this->assertDatabaseHas('github_repositories', [
            'full_name' => 'org/added-repo',
            'installation_id' => $installation->id,
        ]);
    }

    #[Test]
    public function it_soft_deletes_repositories_when_installation_repositories_removed_is_handled(): void
    {
        $app = GithubApp::create([
            'id' => 40030,
            'name' => 'Delete Repo App',
            'client_id' => 'client-30',
            'client_secret' => 'secret-30',
        ]);

        GithubTarget::create(['id' => 999, 'app_id' => $app->id]);

        $installation = GithubAppInstallation::create([
            'id' => 8001,
            'status' => 'active',
            'target_id' => 999,
        ]);

        GithubRepository::create([
            'installation_id' => $installation->id,
            'full_name' => 'org/removed-repo',
            'name' => 'removed-repo',
        ]);

        $payload = [
            'action' => 'removed',
            'installation' => ['id' => $installation->id],
            'repositories_removed' => [
                ['full_name' => 'org/removed-repo', 'name' => 'removed-repo'],
            ],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, $installation, 'installation_repositories', $payload, 'delivery-ir-03');

        $this->assertSoftDeleted('github_repositories', [
            'full_name' => 'org/removed-repo',
        ]);
    }

    #[Test]
    public function it_handles_installation_edited_action(): void
    {
        $app = GithubApp::create([
            'id' => 40040,
            'name' => 'Edit App',
            'client_id' => 'client-40',
            'client_secret' => 'secret-40',
        ]);

        $installation = GithubAppInstallation::create([
            'id' => 9001,
            'status' => 'active',
        ]);

        $payload = [
            'action' => 'edited',
            'installation' => [
                'id' => $installation->id,
                'permissions' => ['contents' => 'read', 'issues' => 'write'],
            ],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, $installation, 'installation', $payload, 'delivery-inst-edited');

        $installation->refresh();
        $this->assertArrayHasKey('permissions', $installation->metadata ?? []);
    }

    #[Test]
    public function it_creates_the_installation_and_its_target_on_installation_created(): void
    {
        $app = GithubApp::create([
            'id' => 40050,
            'name' => 'Install App',
            'client_id' => 'client-50',
            'client_secret' => 'secret-50',
        ]);

        $payload = [
            'action' => 'created',
            'installation' => [
                'id' => 9101,
                'account' => ['id' => 4242, 'login' => 'acme', 'type' => 'Organization'],
            ],
            'repositories' => [
                ['full_name' => 'acme/tool', 'name' => 'tool'],
            ],
        ];

        $service = new EventHandlerService;
        $service->dispatchEvent($app, null, 'installation', $payload, 'delivery-inst-created');

        $this->assertDatabaseHas('github_targets', ['id' => 4242, 'app_id' => $app->id, 'github_target_login' => 'acme']);
        $this->assertDatabaseHas('github_installations', ['id' => 9101, 'target_id' => 4242, 'status' => 'active']);
        $this->assertDatabaseHas('github_repositories', ['full_name' => 'acme/tool', 'installation_id' => 9101]);
        $this->assertSame($app->id, GithubAppInstallation::find(9101)->target->app->id);
    }
}
