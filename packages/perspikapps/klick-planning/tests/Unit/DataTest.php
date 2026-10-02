<?php

use Carbon\CarbonImmutable;
use Perspikapps\KlickPlanning\Data\PlannedItemRef;
use Perspikapps\KlickPlanning\Data\WorkWindow;
use Perspikapps\KlickPlanning\Enums\PlannedItemStatus;

it('checks whether an instant is inside a work window', function () {
    $window = new WorkWindow(
        CarbonImmutable::parse('2026-10-01 08:00'),
        CarbonImmutable::parse('2026-10-01 17:00'),
    );

    expect($window->contains(CarbonImmutable::parse('2026-10-01 08:00')))->toBeTrue()
        ->and($window->contains(CarbonImmutable::parse('2026-10-01 12:30')))->toBeTrue()
        ->and($window->contains(CarbonImmutable::parse('2026-10-01 17:00')))->toBeFalse()
        ->and($window->contains(CarbonImmutable::parse('2026-10-01 07:59')))->toBeFalse();
});

it('round-trips a planned item reference through its string form', function () {
    $ref = PlannedItemRef::fromString((new PlannedItemRef('skedulr', 42))->toString());

    expect($ref->planner)->toBe('skedulr')->and((string) $ref->id)->toBe('42');
});

it('knows which statuses are active', function () {
    expect(PlannedItemStatus::Confirmed->isActive())->toBeTrue()
        ->and(PlannedItemStatus::Done->isActive())->toBeFalse()
        ->and(PlannedItemStatus::Cancelled->isActive())->toBeFalse();
});
