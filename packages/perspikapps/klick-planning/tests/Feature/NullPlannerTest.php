<?php

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Perspikapps\KlickPlanning\Data\MaintenanceRequest;
use Perspikapps\KlickPlanning\Data\PlanningAsset;
use Perspikapps\KlickPlanning\Data\PlanningSubject;
use Perspikapps\KlickPlanning\Data\WorkWindowRequest;
use Perspikapps\KlickPlanning\Enums\PlanningCapability;
use Perspikapps\KlickPlanning\Exceptions\PlanningCapabilityUnavailable;
use Perspikapps\KlickPlanning\Planners\NullPlanner;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->planner = new NullPlanner;
    $this->subject = new PlanningSubject('test.driver', 1, teamId: 1, userId: 1);
    $this->asset = new PlanningAsset('test.vehicle', 1, teamId: 1, label: 'Van');
});

it('supports no capability', function (PlanningCapability $capability) {
    expect($this->planner->supports($capability))->toBeFalse();
})->with(PlanningCapability::cases());

it('answers every read with an empty result', function () {
    $period = CarbonPeriod::create(now()->startOfWeek(), now()->endOfWeek());

    expect($this->planner->workWindows($this->subject, $period))->toBeEmpty()
        ->and($this->planner->activeWorkWindow($this->subject, now()))->toBeNull()
        ->and($this->planner->missions($this->subject, $period))->toBeEmpty()
        ->and($this->planner->upcomingMaintenance($this->asset, $period))->toBeEmpty();
});

it('refuses to schedule work windows', function () {
    $this->planner->createWorkWindow(new WorkWindowRequest(
        $this->subject, CarbonImmutable::now(), CarbonImmutable::now()->addHours(8), 'Shift',
    ));
})->throws(PlanningCapabilityUnavailable::class);

it('refuses to schedule maintenance', function () {
    $this->planner->scheduleMaintenance(new MaintenanceRequest(
        $this->asset, 'Oil change', CarbonImmutable::now()->addWeek(),
    ));
})->throws(PlanningCapabilityUnavailable::class);
