<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\AnalyticsStepWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\CatalogTokensStepWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\ImportRepositoryStepWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\PackagesStepWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\SyncStatusStepWidget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('defines all 5 workflow steps with a label, description, icon and url', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $steps = (new ImportRepositoryStepWidget)->getSteps();

    expect($steps)->toHaveCount(5)
        ->and(array_keys($steps))->toBe([1, 2, 3, 4, 5]);

    foreach ($steps as $step) {
        expect($step['label'])->toBeString()->not->toBeEmpty()
            ->and($step['description'])->toBeString()->not->toBeEmpty()
            ->and($step['icon'])->toBeString()->not->toBeEmpty()
            ->and($step['url'])->toBeString()->not->toBeEmpty();
    }
});

it('pins each step widget to its position in the workflow', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    expect((new ImportRepositoryStepWidget)->getCurrentStep())->toBe(1)
        ->and((new SyncStatusStepWidget)->getCurrentStep())->toBe(2)
        ->and((new PackagesStepWidget)->getCurrentStep())->toBe(3)
        ->and((new CatalogTokensStepWidget)->getCurrentStep())->toBe(4)
        ->and((new AnalyticsStepWidget)->getCurrentStep())->toBe(5);
});
