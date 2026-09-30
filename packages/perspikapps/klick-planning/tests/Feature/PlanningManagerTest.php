<?php

use Perspikapps\KlickPlanning\Contracts\Planner;
use Perspikapps\KlickPlanning\Facades\Planning;
use Perspikapps\KlickPlanning\Planners\NullPlanner;
use Perspikapps\KlickPlanning\PlanningManager;
use Perspikapps\KlickPlanning\Tests\Fixtures\StubPlanner;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Start every test from a manager with no module registrations.
    $this->app->forgetInstance(PlanningManager::class);
    $this->app->singleton(PlanningManager::class, fn ($app) => new PlanningManager($app));
    config()->set('klick-planning.driver', 'auto');
});

it('falls back to the null planner when nothing is registered', function () {
    expect(app(Planner::class))->toBeInstanceOf(NullPlanner::class)
        ->and(app(Planner::class)->name())->toBe('null');
});

it('resolves the first registered planner in auto mode', function () {
    Planning::register('first', fn () => new StubPlanner('first'));
    Planning::register('second', fn () => new StubPlanner('second'));

    expect(app(Planner::class)->name())->toBe('first')
        ->and(Planning::registered())->toBe(['first', 'second']);
});

it('resolves an explicitly configured planner', function () {
    Planning::register('first', fn () => new StubPlanner('first'));
    Planning::register('second', fn () => new StubPlanner('second'));
    config()->set('klick-planning.driver', 'second');

    expect(app(Planner::class)->name())->toBe('second');
});

it('resolves a planner registered by class name through the container', function () {
    Planning::register('stub', StubPlanner::class);

    expect(app(Planner::class))->toBeInstanceOf(StubPlanner::class);
});

it('re-resolves auto after a late registration', function () {
    expect(app(Planner::class)->name())->toBe('null');

    Planning::register('late', fn () => new StubPlanner('late'));

    expect(app(Planner::class)->name())->toBe('late');
});

it('rejects reserved planner names', function (string $name) {
    Planning::register($name, fn () => new StubPlanner);
})->with(['auto', 'null'])->throws(InvalidArgumentException::class);
