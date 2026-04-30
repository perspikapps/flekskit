<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\SynoPkgHub\Listeners\HandleGithubReleaseEvent;
use Modules\SynoPkgHub\Models\GithubProject;
use Modules\SynoPkgHub\Models\GithubRelease;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    // Create the SynoPkgHub tables required for these tests
    Schema::create('synopkg_github_projects', function ($table) {
        $table->id();
        $table->unsignedBigInteger('team_id')->index();
        $table->string('full_name')->unique();
        $table->string('name')->nullable();
        $table->text('description')->nullable();
        $table->string('url')->nullable();
        $table->timestamps();
    });

    Schema::create('synopkg_github_releases', function ($table) {
        $table->id();
        $table->foreignId('github_project_id')->constrained('synopkg_github_projects')->cascadeOnDelete();
        $table->string('release_tag');
        $table->string('release_url');
        $table->string('spk_url')->nullable();
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('synopkg_github_releases');
    Schema::dropIfExists('synopkg_github_projects');
});

it('creates a GithubRelease when release event matches a declared project and tenant', function () {
    $app = GithubApp::create([
        'name' => 'Test App',
        'client_id' => 'client-1',
        'client_secret' => 'secret-1',
    ]);

    $installation = GithubAppInstall::create([
        'app_id' => $app->id,
        'tenant_id' => 42,
        'status' => 'active',
    ]);

    $project = GithubProject::create([
        'team_id' => 42,
        'full_name' => 'owner/my-pkg',
    ]);

    $payload = [
        'repository' => ['full_name' => 'owner/my-pkg'],
        'release' => [
            'tag_name' => 'v1.2.3',
            'html_url' => 'https://github.com/owner/my-pkg/releases/tag/v1.2.3',
            'assets' => [
                ['name' => 'package.spk', 'browser_download_url' => 'https://example.com/package.spk'],
            ],
        ],
    ];

    $event = new ReleaseEvent($app, $installation, 'release', $payload, 'delivery-1');

    (new HandleGithubReleaseEvent)->handle($event);

    $this->assertDatabaseHas('synopkg_github_releases', [
        'github_project_id' => $project->id,
        'release_tag' => 'v1.2.3',
        'release_url' => 'https://github.com/owner/my-pkg/releases/tag/v1.2.3',
        'spk_url' => 'https://example.com/package.spk',
    ]);
});

it('ignores release events for unregistered repositories', function () {
    $app = GithubApp::create([
        'name' => 'Test App',
        'client_id' => 'client-1',
        'client_secret' => 'secret-1',
    ]);

    $installation = GithubAppInstall::create([
        'app_id' => $app->id,
        'tenant_id' => 42,
        'status' => 'active',
    ]);

    $payload = [
        'repository' => ['full_name' => 'owner/unknown-repo'],
        'release' => [
            'tag_name' => 'v1.0.0',
            'html_url' => 'https://github.com/owner/unknown-repo/releases/tag/v1.0.0',
            'assets' => [],
        ],
    ];

    $event = new ReleaseEvent($app, $installation, 'release', $payload, 'delivery-2');

    (new HandleGithubReleaseEvent)->handle($event);

    expect(GithubRelease::count())->toBe(0);
});

it('ignores release events when tenant id does not match project team id', function () {
    $app = GithubApp::create([
        'name' => 'Test App',
        'client_id' => 'client-1',
        'client_secret' => 'secret-1',
    ]);

    // installation belongs to tenant 99
    $installation = GithubAppInstall::create([
        'app_id' => $app->id,
        'tenant_id' => 99,
        'status' => 'active',
    ]);

    // project belongs to team 42
    GithubProject::create([
        'team_id' => 42,
        'full_name' => 'owner/my-pkg',
    ]);

    $payload = [
        'repository' => ['full_name' => 'owner/my-pkg'],
        'release' => [
            'tag_name' => 'v2.0.0',
            'html_url' => 'https://github.com/owner/my-pkg/releases/tag/v2.0.0',
            'assets' => [],
        ],
    ];

    $event = new ReleaseEvent($app, $installation, 'release', $payload, 'delivery-3');

    (new HandleGithubReleaseEvent)->handle($event);

    expect(GithubRelease::count())->toBe(0);
});

it('maps the release event in EventHandlerService', function () {
    $service = app(\Perspikapps\LaravelGithubApp\Services\EventHandlerService::class);

    expect($service->getEventClassForName('release'))
        ->toBe(ReleaseEvent::class);
});
