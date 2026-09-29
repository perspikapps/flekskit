<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\Kontext\Actions\Runtime\BuildDeploymentImage;
use Modules\Kontext\Actions\Runtime\MintGithubInstallationToken;
use Modules\Kontext\Actions\Runtime\PrepareGithubBuildContext;
use Modules\Kontext\Actions\Runtime\ResolveImageBuilder;
use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Enums\TriggeredBy;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Jobs\RunDeploymentJob;
use Modules\Kontext\Listeners\DeployOnGithubRelease;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Models\ServerSource;
use Modules\Kontext\Runtime\Fake\FakeImageBuilder;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Perspikapps\LaravelGithubApp\Events\GithubTargetUpdatedEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

use function Modules\Kontext\Tests\githubRepository;

require_once __DIR__.'/../../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['kontext.runtime.default_driver' => 'fake']);
    FakeImageBuilder::$built = [];
    Event::fake([GithubTargetUpdatedEvent::class]);
});

/**
 * A GitHub-style tarball: everything under a single "{owner}-{repo}-{sha}/" directory.
 */
function githubTarball(array $files): string
{
    $dir = sys_get_temp_dir().'/kontext-tarball-'.uniqid();
    foreach ($files as $path => $contents) {
        File::ensureDirectoryExists(dirname("{$dir}/acme-weather-mcp-abc123/{$path}"));
        File::put("{$dir}/acme-weather-mcp-abc123/{$path}", $contents);
    }

    $tar = new PharData("{$dir}.tar");
    $tar->buildFromDirectory($dir);
    $tar->compress(Phar::GZ);
    $bytes = file_get_contents("{$dir}.tar.gz");
    File::deleteDirectory($dir);
    @unlink("{$dir}.tar");
    @unlink("{$dir}.tar.gz");

    return $bytes;
}

function fakeGithub(string $tarball): void
{
    Http::fake([
        'api.github.com/app/installations/303/access_tokens' => Http::response(['token' => 'ghs_installation'], 201),
        'api.github.com/repos/acme/weather-mcp/tarball/*' => Http::response($tarball, 200, ['Content-Type' => 'application/x-gzip']),
    ]);
}

it('mints a read-only installation token for the repository', function () {
    Http::fake(['api.github.com/*' => Http::response(['token' => 'ghs_x'], 201)]);

    expect((new MintGithubInstallationToken)->handle(githubRepository()))->toBe('ghs_x');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.github.com/app/installations/303/access_tokens'
        && $request['permissions'] === ['contents' => 'read']
        && $request['repositories'] === ['weather-mcp']
        && str_starts_with($request->header('Authorization')[0], 'Bearer ey'));
});

it('prepares a build context with the repository at its root and a generated Dockerfile', function () {
    fakeGithub(githubTarball(['package.json' => '{"name":"weather"}', 'src/index.js' => 'console.log(1)']));

    $context = (new PrepareGithubBuildContext)->handle(githubRepository(), [
        'ref' => 'v1.2.0',
        'build_strategy' => BuildStrategy::Node->value,
        'dockerfile_path' => null,
    ]);

    $entries = collect(iterator_to_array(new RecursiveIteratorIterator(new PharData($context['contextPath']))))
        ->keys()
        ->map(fn (string $path) => str($path)->after('.tar/')->toString())
        ->sort()->values()->all();

    expect($context['dockerfile'])->toBe(PrepareGithubBuildContext::GENERATED_DOCKERFILE)
        ->and($entries)->toBe(['Dockerfile.kontext', 'package.json', 'src/index.js'])
        ->and(file_get_contents("phar://{$context['contextPath']}/Dockerfile.kontext"))
        ->toContain('FROM '.config('kontext.runtime.images.node'))
        ->toContain('npm ci');

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/tarball/v1.2.0')
        && $request->hasHeader('Authorization', 'Bearer ghs_installation'));

    File::deleteDirectory($context['workdir']);
});

it('requires the Dockerfile to exist for the dockerfile strategy', function () {
    fakeGithub(githubTarball(['README.md' => '# hi']));

    (new PrepareGithubBuildContext)->handle(githubRepository(), [
        'ref' => 'main',
        'build_strategy' => BuildStrategy::Dockerfile->value,
        'dockerfile_path' => 'docker/Dockerfile',
    ]);
})->throws(DeploymentException::class, 'docker/Dockerfile not found');

it('builds GitHub sources on the builder host and records the image', function () {
    fakeGithub(githubTarball(['package.json' => '{}']));
    $host = RuntimeHost::factory()->create(['is_builder' => true]);
    $source = ServerSource::factory()->create([
        'type' => SourceType::GitHub,
        'github_repository_id' => githubRepository()->id,
        'build_strategy' => BuildStrategy::Node,
        'ref' => 'main',
    ]);
    $deployment = Deployment::factory()->create([
        'server_id' => $source->server_id,
        'host_id' => $host->id,
        'image_ref' => null,
        'source_snapshot' => ['type' => 'github', 'github_repository_id' => $source->github_repository_id, 'build_strategy' => 'node', 'ref' => 'main', 'dockerfile_path' => null],
    ]);

    $image = (new BuildDeploymentImage)->handle($deployment);

    expect($image)->toBe('kontext/'.$source->server->slug.':'.$deployment->id)
        ->and($deployment->fresh()->image_ref)->toBe($image)
        ->and($deployment->fresh()->status)->toBe(DeploymentStatus::Building)
        ->and($deployment->fresh()->build_log)->toContain('fake build of')
        ->and(FakeImageBuilder::$built[0]->dockerfile)->toBe('Dockerfile.kontext')
        ->and(file_exists(FakeImageBuilder::$built[0]->contextPath))->toBeFalse();
});

it('builds GitHub sources for Fly targets on Fly, without a Docker builder or tarball', function () {
    RuntimeHost::query()->delete();
    $host = RuntimeHost::factory()->fly()->create();
    $repository = githubRepository();
    $source = ServerSource::factory()->create([
        'type' => SourceType::GitHub,
        'github_repository_id' => $repository->id,
        'build_strategy' => BuildStrategy::Python,
        'ref' => 'v3.0.0',
    ]);
    $app = 'kontext-'.$source->server->slug;
    $deployment = Deployment::factory()->create([
        'server_id' => $source->server_id,
        'host_id' => $host->id,
        'image_ref' => null,
        'source_snapshot' => ['type' => 'github', 'github_repository_id' => $repository->id, 'build_strategy' => 'python', 'ref' => 'v3.0.0', 'dockerfile_path' => null],
    ]);

    Http::fake([
        'api.github.com/app/installations/303/access_tokens' => Http::response(['token' => 'ghs_fly'], 201),
        "api.machines.dev/v1/apps/{$app}" => Http::response(['name' => $app]),
        "api.machines.dev/v1/apps/{$app}/machines" => Http::response(['id' => 'b-9']),
        "api.machines.dev/v1/apps/{$app}/machines/b-9/wait*" => Http::response([]),
        "api.machines.dev/v1/apps/{$app}/machines/b-9" => Http::response(['events' => [['type' => 'exit', 'request' => ['exit_event' => ['exit_code' => 0]]]]]),
        'api.fly.io/api/v1/apps/*' => Http::response(['data' => [['attributes' => ['timestamp' => 't', 'message' => 'using token ghs_fly']]]]),
    ]);

    $image = (new BuildDeploymentImage)->handle($deployment);

    expect($image)->toBe("registry.fly.io/{$app}:{$deployment->id}")
        ->and($deployment->fresh()->image_ref)->toBe($image)
        ->and($deployment->fresh()->build_log)->toContain('using token ********')
        ->and($deployment->fresh()->build_log)->not->toContain('ghs_fly');

    Http::assertSent(fn (Request $request) => $request->url() === "https://api.machines.dev/v1/apps/{$app}/machines"
        && str_contains(implode(' ', $request['config']['init']['cmd']), 'context=https://github.com/acme/weather-mcp.git#v3.0.0')
        && str_contains(base64_decode(collect($request['config']['files'])->firstWhere('guest_path', '/workspace/Dockerfile')['raw_value']), 'uv pip install'));
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/tarball/'));
});

it('uses the stock runtime image for npm and PyPI sources', function () {
    $npm = Deployment::factory()->create(['image_ref' => null, 'source_snapshot' => ['type' => 'npm']]);
    $pypi = Deployment::factory()->create(['image_ref' => null, 'source_snapshot' => ['type' => 'pypi']]);

    expect((new BuildDeploymentImage)->handle($npm))->toBe(config('kontext.runtime.images.node'))
        ->and((new BuildDeploymentImage)->handle($pypi))->toBe(config('kontext.runtime.images.python'));
});

it('refuses to build without any builder host', function () {
    RuntimeHost::query()->delete();

    (new ResolveImageBuilder)->handle(RuntimeHost::factory()->fly()->create());
})->throws(DeploymentException::class, 'No active image builder host');

it('auto-deploys opted-in servers when a release is published', function () {
    Queue::fake();
    RuntimeHost::factory()->create();
    $repository = githubRepository();
    $optedIn = ServerSource::factory()->create(['type' => SourceType::GitHub, 'github_repository_id' => $repository->id, 'build_strategy' => BuildStrategy::Node, 'auto_deploy_on_release' => true]);
    ServerSource::factory()->create(['type' => SourceType::GitHub, 'github_repository_id' => $repository->id, 'build_strategy' => BuildStrategy::Node, 'auto_deploy_on_release' => false]);

    $app = GithubApp::find(101);
    $event = fn (array $release, string $action = 'published') => new GithubReleaseEvent(
        app: $app,
        installation: null,
        eventName: 'release',
        payload: ['repository' => ['full_name' => 'acme/weather-mcp'], 'release' => $release],
        deliveryId: 'd-1',
        action: $action,
    );

    (new DeployOnGithubRelease)->handle($event(['tag_name' => 'v2.0.0']));
    (new DeployOnGithubRelease)->handle($event(['tag_name' => 'v2.1.0-rc1', 'prerelease' => true]));
    (new DeployOnGithubRelease)->handle($event(['tag_name' => 'v2.2.0'], 'created'));

    $deployment = Deployment::sole();
    expect($deployment->server_id)->toBe($optedIn->server_id)
        ->and($deployment->triggered_by)->toBe(TriggeredBy::Release)
        ->and($deployment->release_tag)->toBe('v2.0.0')
        ->and($deployment->source_snapshot['ref'])->toBe('v2.0.0');

    Queue::assertPushed(RunDeploymentJob::class, 1);
});
