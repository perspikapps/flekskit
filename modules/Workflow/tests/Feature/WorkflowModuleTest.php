<?php

use Illuminate\Support\Facades\Route;
use Modules\Workflow\Providers\WorkflowServiceProvider;
use Tests\TestCase;

uses(TestCase::class);

it('adds no page or endpoint until it has a real one', function () {
    app()->register(WorkflowServiceProvider::class);

    expect(collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains($route->uri(), 'workflow'))
        ->map->uri()->all())->toBe([]);
});
