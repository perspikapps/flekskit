<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\LogSynologyRequest;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Models\CatalogToken;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('records a synology-type ImportLog entry with the raw request params as details', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    $catalogToken = CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $query = ['arch' => 'x86_64', 'build' => '42818', 'language' => 'enu', 'unique' => 'synology_x86_64_42818'];

    $log = (new LogSynologyRequest)->handle($catalogToken, $query);

    expect($log->team_id)->toBe($team->id)
        ->and($log->type)->toBe(ImportLogType::Synology)
        ->and($log->status)->toBe(ImportStatus::Successful)
        ->and($log->github_repository_id)->toBeNull()
        ->and($log->release_tag)->toBeNull()
        ->and(json_decode($log->details, true))->toBe($query);
});
