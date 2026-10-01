<?php

use App\Providers\Filament\AppPanelProvider;
use App\Providers\NativeAppServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Nwidart\Modules\Facades\Module;
use Perspikapps\KlickNative\Surface;
use Perspikapps\KlickNative\Testing\InteractsWithMobileSurface;

uses(InteractsWithMobileSurface::class);

afterEach(fn () => $this->restoreServerSurface());

it('boots the server surface with panels and the device API', function () {
    expect(Surface::isServer())->toBeTrue()
        ->and(Route::has('filament.app.auth.login'))->toBeTrue()
        ->and(Route::has('filament.admin.pages.dashboard'))->toBeTrue()
        ->and(Route::has('api.klick-native.devices.enroll'))->toBeTrue()
        ->and(Route::has('klick-native.enroll'))->toBeFalse();
});

it('boots the mobile surface without any panel or web authentication', function () {
    $this->bootMobileSurface();

    $uris = collect(Route::getRoutes()->getRoutes())->map->uri();

    expect(Surface::isMobile())->toBeTrue()
        ->and(Route::has('klick-native.enroll'))->toBeTrue()
        ->and(Route::has('api.klick-native.devices.enroll'))->toBeFalse()
        ->and($uris->filter(fn ($uri) => str_starts_with($uri, 'app') || str_starts_with($uri, 'admin'))->all())->toBe([])
        ->and($uris->intersect(['login', 'register', 'dashboard'])->all())->toBe([])
        ->and(app()->getProviders(AppPanelProvider::class))->toBe([])
        ->and(app()->getProviders(NativeAppServiceProvider::class))->not->toBe([]);

    $this->get('/')->assertRedirect('/klick-native');
    $this->get('/klick-native/enroll')->assertOk();
});

it('does not boot modules without a mobile surface on the phone', function () {
    expect(Module::isEnabled('SynoPkgHub'))->toBeTrue()
        ->and(Route::has('synopkghub.welcome'))->toBeTrue();

    $this->bootMobileSurface();

    $uris = collect(Route::getRoutes()->getRoutes())->map->uri();

    expect(Module::isEnabled('SynoPkgHub'))->toBeFalse()
        ->and(Module::isEnabled('Skedulr'))->toBeFalse()
        ->and(Route::has('synopkghub.welcome'))->toBeFalse()
        ->and($uris->filter(fn ($uri) => str_starts_with($uri, 'synopkghub') || str_starts_with($uri, 'api/v1/'))->all())->toBe([]);
});

it('keeps device-only tables off the server and server tables off the device', function () {
    $this->artisan('migrate');

    expect(Schema::hasTable('klick_native_devices'))->toBeTrue()
        ->and(Schema::hasTable('klick_native_outbox'))->toBeFalse();

    $this->bootMobileSurface();

    expect(Schema::hasTable('klick_native_outbox'))->toBeTrue()
        ->and(Schema::hasTable('klick_native_devices'))->toBeFalse();
});
