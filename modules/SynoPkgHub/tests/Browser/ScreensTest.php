<?php

use App\Models\Team;
use App\Models\User;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\TriggeredBy;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\Download;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

// The shared browser setup (browserReady, capture) lives in tests/Pest.php.
if (! function_exists('browserReady') || ! browserReady()) {
    return;
}

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Olivia Owner', 'is_admin' => true])->fresh();
    $this->team = Team::factory()->create(['name' => 'Acme NAS', 'user_id' => $this->owner->id]);
    $guestTeam = Team::factory()->create(['name' => 'Partner Lab']);

    $app = GithubApp::create(['id' => 1, 'name' => 'Acme app', 'client_id' => 'acme', 'client_secret' => 'secret']);
    GithubAppVisibility::create(['github_app_id' => $app->id, 'tenant_type' => $this->team->getMorphClass(), 'tenant_id' => $this->team->id, 'enabled' => true]);
    $target = GithubTarget::create(['id' => 1, 'app_id' => $app->id, 'github_target_type' => 'organization', 'github_target_login' => 'acme']);
    $installation = GithubAppInstallation::create(['id' => 1, 'target_id' => $target->id, 'status' => 'active']);
    $connected = GithubAppRepository::create(['installation_id' => $installation->id, 'full_name' => 'acme/backup-tools', 'name' => 'backup-tools', 'url' => 'https://github.com/acme/backup-tools']);

    $this->repository = PackageGitRepository::factory()->create([
        'team_id' => $this->team->id,
        'github_repository_id' => $connected->id,
        'name' => 'Backup tools',
        'url' => 'https://github.com/acme/backup-tools',
    ]);
    $this->package = Package::create([
        'github_repository_id' => $this->repository->id,
        'name' => 'Backup Agent',
        'package' => 'acme/backup-tools',
        'url' => $this->repository->url,
        'description' => 'Nightly backups for the NAS.',
    ]);
    $version = Version::create([
        'package_id' => $this->package->id,
        'version' => '0012',
        'upstream_version' => '1.4.0',
        'maintainer' => 'Acme',
        'license' => 'MIT',
    ]);
    $firmware = Firmware::create(['build' => 72806, 'version' => '7.2', 'type' => 'release']);
    $build = Build::create([
        'version_id' => $version->id,
        'firmware_id' => $firmware->id,
        'asset_id' => '1',
        'url' => 'https://example.com/backup-agent.spk',
        'active' => true,
    ]);
    $architecture = Architecture::firstOrCreate(['code' => 'geminilake'], ['family' => 'x86_64']);
    $build->architectures()->attach($architecture);
    Download::create([
        'build_id' => $build->id,
        'architecture_id' => $architecture->id,
        'firmware_build' => 72806,
        'ip_address' => '192.0.2.10',
        'user_agent' => 'synology_geminilake_920+',
    ]);

    $log = ['github_repository_id' => $this->repository->id, 'team_id' => $this->team->id, 'triggered_by' => TriggeredBy::cases()[0]->value];
    ImportLog::factory()->create([...$log, 'release_tag' => 'v1.4.0', 'packages_found' => 1, 'builds_created' => 1]);
    ImportLog::factory()->failed()->create([...$log, 'release_tag' => 'v1.3.0', 'error_message' => 'No .spk file in the release.', 'type' => ImportLogType::SyncRelease->value]);

    CatalogToken::factory()->create(['team_id' => $this->team->id, 'user_id' => $this->owner->id, 'name' => 'Office NAS']);
    $this->grant = CatalogGrant::factory()->create([
        'package_git_repository_id' => $this->repository->id,
        'granted_team_id' => $guestTeam->id,
        'granted_by_user_id' => $this->owner->id,
    ]);
});

it('shows the public page', function () {
    $page = visit('/synopkghub')->assertSee('SynoPkgHub');

    capture($page, 'synopkghub-welcome');
});

it('shows the signed-in screen', function (string $screen, string $path, array $texts) {
    $this->actingAs($this->owner);

    $page = visit(strtr($path, [
        '{team}' => $this->team->id,
        '{repository}' => $this->repository->id,
        '{package}' => $this->package->id,
        '{grant}' => $this->grant->id,
    ]));

    foreach ($texts as $text) {
        $page->assertSee($text);
    }

    capture($page, "synopkghub-{$screen}");
})->with([
    ['repositories', '/app/{team}/syno-pkg-hub/package-git-repositories', ['Backup tools']],
    ['repository-create', '/app/{team}/syno-pkg-hub/package-git-repositories/create', ['Create']],
    ['repository-view', '/app/{team}/syno-pkg-hub/package-git-repositories/{repository}', ['Import History', 'v1.4.0', 'Shared With']],
    ['repository-edit', '/app/{team}/syno-pkg-hub/package-git-repositories/{repository}/edit', ['acme/backup-tools', 'Save changes']],
    ['packages', '/app/{team}/syno-pkg-hub/packages', ['Backup Agent']],
    ['package-view', '/app/{team}/syno-pkg-hub/packages/{package}', ['Package Details', '1.4.0-0012', 'geminilake']],
    ['catalog-tokens', '/app/{team}/syno-pkg-hub/catalog-tokens', ['Office NAS']],
    ['import-logs', '/app/{team}/syno-pkg-hub/import-logs', ['v1.4.0', 'v1.3.0']],
    ['catalog-analytics', '/app/{team}/syno-pkg-hub/catalog-analytics', ['Backup Agent', 'geminilake']],
    ['settings', '/app/{team}/syno-pkg-hub/syno-pkg-hub-settings', ['SynoPkgHub Settings', 'Allow pre-release imports']],
    ['admin-grants', '/admin/catalog-grants', ['Backup tools', 'Partner Lab']],
    ['admin-grant-create', '/admin/catalog-grants/create', ['Granted Team']],
    ['admin-grant-edit', '/admin/catalog-grants/{grant}/edit', ['Granted Team', 'Save changes']],
]);
