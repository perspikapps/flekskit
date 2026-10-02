<?php

use Illuminate\Support\Facades\Route;
use Native\Mobile\Edge\Contracts\NativeRouteFallback;
use Perspikapps\KlickNative\Native\NativeScreenFallback;
use Perspikapps\KlickNative\Support\NativeRoute;
use Tests\TestCase;

uses(TestCase::class);

it('binds the kit fallback for native routes opened outside the app', function () {
    expect(app(NativeRouteFallback::class))->toBeInstanceOf(NativeScreenFallback::class);
});

it('renders the declared web equivalent of a native screen', function () {
    Route::middleware('web')->get('/kn-web-drive', fn () => 'web drive')->name('kn.web.drive');
    Route::middleware('web')->group(fn () => NativeRoute::screen('/kn-drive', 'App\\Native\\DriveScreen', 'kn.drive', web: 'kn.web.drive'));
    Route::getRoutes()->refreshNameLookups();

    $this->get('/kn-drive')->assertRedirect('/kn-web-drive');
});

it('explains that a screen only exists in the app when there is no web equivalent', function () {
    Route::middleware('web')->group(fn () => NativeRoute::screen('/kn-sos', 'App\\Native\\SosScreen', 'kn.sos'));

    $this->get('/kn-sos')->assertOk()->assertSee(__('This screen is only available in the mobile app.'));
});
