<?php

use App\Actions\ListModules;
use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Facades\Module;

it('lists every enabled module by priority, linking only those with a home page', function () {
    $modules = app(ListModules::class)->handle();

    expect($modules)->not->toBeEmpty()
        ->and(array_column($modules, 'name'))->toBe(array_values(array_map(fn ($module) => $module->getName(), Module::getOrdered('desc'))));

    foreach ($modules as $module) {
        $home = strtolower($module['name']).'.welcome';

        expect($module['url'])->toBe(Route::has($home) ? route($home) : null);
    }
});

it('shows enabled modules to guests and hides disabled ones', function () {
    $this->get('/modules')
        ->assertOk()
        ->assertSee(array_map(fn ($module) => $module->getName(), Module::allEnabled()))
        ->assertDontSee(array_map(fn ($module) => $module->getName(), Module::allDisabled()));
});

it('still renders when no module is enabled', function () {
    $this->mock(ListModules::class)->shouldReceive('handle')->andReturn([]);

    $this->get('/modules')->assertOk()->assertSee('No module is enabled');
});

it('links the landing page to the module list', function () {
    $this->get('/')->assertOk()->assertSee(route('modules'));
});

it('follows a change of enabled modules without waiting for a cache', function () {
    expect(Module::getHighestPriorityModule())->not->toBeNull();

    Module::partialMock()->shouldReceive('getOrdered')->andReturn([]);

    expect(Module::getHighestPriorityModule())->toBeNull();
});
