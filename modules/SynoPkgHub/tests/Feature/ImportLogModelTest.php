<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Enums\TriggeredBy;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('saves import log with all fields', function () {
    $team = Team::factory()->create();
    $repo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $log = ImportLog::create([
        'github_repository_id' => $repo->id,
        'team_id' => $team->id,
        'release_tag' => 'v1.2.3',
        'triggered_by' => 'command',
        'packages_found' => 3,
        'builds_created' => 2,
        'missing_flag' => false,
        'error_message' => null,
    ]);

    expect($log->id)->not->toBeNull()
        ->and($log->release_tag)->toBe('v1.2.3')
        ->and($log->packages_found)->toBe(3)
        ->and($log->builds_created)->toBe(2);

    $this->assertDatabaseHas('synopkg_import_logs', [
        'github_repository_id' => $repo->id,
        'team_id' => $team->id,
        'release_tag' => 'v1.2.3',
        'triggered_by' => 'command',
        'packages_found' => 3,
        'builds_created' => 2,
    ]);
});

it('casts triggered by to enum', function () {
    $log = ImportLog::factory()->create(['triggered_by' => 'webhook']);

    $fresh = $log->fresh();

    expect($fresh->triggered_by)->toBeInstanceOf(TriggeredBy::class)
        ->and($fresh->triggered_by)->toBe(TriggeredBy::Webhook);
});

it('casts missing flag to boolean', function () {
    $log = ImportLog::factory()->missing()->create();

    $fresh = $log->fresh();

    expect($fresh->missing_flag)->toBeBool()
        ->and($fresh->missing_flag)->toBeTrue();
});

it('belongs to github repository', function () {
    $repo = PackageGitRepository::factory()->create();
    $log = ImportLog::factory()->create(['github_repository_id' => $repo->id]);

    expect($log->githubRepository)->toBeInstanceOf(PackageGitRepository::class)
        ->and($log->githubRepository->id)->toBe($repo->id);
});

it('belongs to team', function () {
    $team = Team::factory()->create();
    $log = ImportLog::factory()->create(['team_id' => $team->id]);

    expect($log->team)->toBeInstanceOf(Team::class)
        ->and($log->team->id)->toBe($team->id);
});

it('can be counted from the github repository relation', function () {
    $repo = PackageGitRepository::factory()->create();
    ImportLog::factory()->count(2)->create(['github_repository_id' => $repo->id]);

    $freshRepo = PackageGitRepository::query()
        ->withCount('importLogs')
        ->findOrFail($repo->id);

    expect($freshRepo->import_logs_count)->toBe(2);
});

it('can be created in failed state via factory', function () {
    $log = ImportLog::factory()->failed()->create();

    expect($log->error_message)->not->toBeNull()
        ->and($log->packages_found)->toBe(0)
        ->and($log->builds_created)->toBe(0)
        ->and($log->status)->toBe(ImportStatus::Failed);

    $this->assertDatabaseHas('synopkg_import_logs', [
        'id' => $log->id,
        'packages_found' => 0,
        'builds_created' => 0,
    ]);
});

it('casts type and status to enums', function () {
    $log = ImportLog::factory()->syncRelease()->create();

    $fresh = $log->fresh();

    expect($fresh->type)->toBeInstanceOf(ImportLogType::class)
        ->and($fresh->type)->toBe(ImportLogType::SyncRelease)
        ->and($fresh->status)->toBeInstanceOf(ImportStatus::class)
        ->and($fresh->status)->toBe(ImportStatus::Successful);
});

it('can be created in skipped state via factory', function () {
    $log = ImportLog::factory()->skipped()->create();

    expect($log->type)->toBe(ImportLogType::SyncRelease)
        ->and($log->status)->toBe(ImportStatus::Skipped)
        ->and($log->packages_found)->toBe(0)
        ->and($log->builds_created)->toBe(0);
});
