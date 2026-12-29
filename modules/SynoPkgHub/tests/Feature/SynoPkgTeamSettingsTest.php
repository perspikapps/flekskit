<?php

use App\Models\Team;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages\SynoPkgHubSettings;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('saves allow prerelease setting', function () {
    $team = Team::factory()->create();

    $settings = SynoPkgTeamSettings::create([
        'team_id' => $team->id,
        'allow_prerelease' => true,
    ]);

    expect($settings->id)->not->toBeNull()
        ->and($settings->team_id)->toBe($team->id)
        ->and($settings->allow_prerelease)->toBeTrue();

    $this->assertDatabaseHas('synopkg_team_settings', [
        'team_id' => $team->id,
        'allow_prerelease' => 1,
    ]);
});

it('defaults allow prerelease to false', function () {
    $settings = SynoPkgTeamSettings::factory()->create();

    expect($settings->fresh()->allow_prerelease)->toBeFalse();
});

it('belongs to team', function () {
    $team = Team::factory()->create();
    $settings = SynoPkgTeamSettings::factory()->create(['team_id' => $team->id]);

    expect($settings->team)->toBeInstanceOf(Team::class)
        ->and($settings->team->id)->toBe($team->id);
});

it('casts allow prerelease to boolean', function () {
    $team = Team::factory()->create();
    $settings = SynoPkgTeamSettings::create([
        'team_id' => $team->id,
        'allow_prerelease' => true,
    ]);

    expect($settings->fresh()->allow_prerelease)->toBeBool()
        ->and($settings->fresh()->allow_prerelease)->toBeTrue();
});

it('shows the pre-release switch on the settings page and saves it', function () {
    $team = Team::factory()->create();
    $this->actingAs($team->owner);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($team);

    Livewire::test(SynoPkgHubSettings::class)
        ->assertSee('Allow pre-release imports')
        ->set('allow_prerelease', true)
        ->call('save');

    expect(SynoPkgTeamSettings::where('team_id', $team->id)->first()->allow_prerelease)->toBeTrue();
});
