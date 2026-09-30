<?php

use Illuminate\Support\Facades\Http;
use Perspikapps\KlickNative\Actions\EnqueueOutboxItem;
use Perspikapps\KlickNative\Actions\SetDevicePin;
use Perspikapps\KlickNative\Actions\StoreDeviceCredentials;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Testing\InteractsWithMobileSurface;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use Tests\TestCase;

/*
| The kit's app shell, driven in Chromium at phone size, as a driver would:
| pair with a code, choose a PIN, unlock, fix a failed upload.
*/

uses(TestCase::class, InteractsWithMobileSurface::class)->group('browser');

beforeEach(function () {
    $this->capabilities = $this->bootMobileSurface(withVite: true);
    config()->set('klick-native.api.base_url', 'https://fleet.test');
    app(SurfaceRegistry::class)->register(new TestSurface);
});

afterEach(fn () => $this->restoreServerSurface());

/**
 * Every link, button and field is at least 44×44 CSS pixels.
 */
const KN_TOUCH_TARGETS = <<<'JS'
    () => [...document.querySelectorAll('a, button, input:not([type=hidden])')]
        .filter(el => el.offsetParent !== null)
        .filter(el => { const r = el.getBoundingClientRect(); return r.height < 44 || r.width < 44; })
        .map(el => el.outerHTML.slice(0, 80))
    JS;

it('pairs a phone with a code, sets a PIN and opens the app', function () {
    Http::fake(['fleet.test/api/v1/native/devices/enroll' => Http::response([
        'device_uuid' => 'x', 'access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's', 'abilities' => ['native:test'],
    ], 201)]);

    $page = visit('/klick-native/enroll')->on()->mobile();

    $page->assertSee('Connect this phone')
        ->assertNoAccessibilityIssues()
        ->type('code', 'abcde-fghjk')
        ->press('Connect')
        ->assertPathIs('/klick-native/pin')
        ->type('pin', '482916')
        ->type('pin_confirmation', '482916')
        ->press('Save PIN')
        ->assertPathIs('/klick-native/diagnostics')
        ->assertSee('About this phone')
        ->assertSee('secure_store')
        ->assertNoSmoke();

    expect($page->script(KN_TOUCH_TARGETS))->toBe([]);
});

it('explains an invalid code without leaving the screen', function () {
    Http::fake(['fleet.test/*' => Http::response(['error' => ['code' => 'enrollment_invalid', 'message' => 'This code is invalid or has expired.']], 422)]);

    visit('/klick-native/enroll')->on()->mobile()
        ->type('code', 'ZZZZZ-ZZZZZ')
        ->press('Connect')
        ->assertPathIs('/klick-native/enroll')
        ->assertSee('This code is invalid or has expired.');
});

it('asks for the PIN before showing data and comes back to the requested screen', function () {
    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's']);
    app(SetDevicePin::class)->handle('482916');

    visit('/klick-native/sync')->on()->mobile()
        ->assertPathIs('/klick-native/unlock')
        ->type('pin', '111111')
        ->press('@unlock-submit')
        ->assertSee('Wrong PIN. 4 attempts left.')
        ->type('pin', '482916')
        ->press('@unlock-submit')
        ->assertPathIs('/klick-native/sync')
        ->assertSee('Nothing failed. All good.');
});

it('lets the driver retry an upload that failed', function () {
    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's']);
    app(SetDevicePin::class)->handle('482916');
    $item = app(EnqueueOutboxItem::class)->handle('trip.1', 'POST', '/trips');
    $item->forceFill(['status' => OutboxStatus::Dead, 'last_error' => 'Trip is already closed'])->save();

    visit('/klick-native/unlock')->on()->mobile()
        ->type('pin', '482916')
        ->press('@unlock-submit')
        ->navigate('/klick-native/sync')
        ->assertSee('Trip is already closed')
        ->press('Retry')
        ->assertSee('Nothing failed. All good.');

    expect($item->fresh()->status)->toBe(OutboxStatus::Pending);
});

it('renders the shell in French and in dark mode', function () {
    visit('/klick-native/enroll')->on()->mobile()->withLocale('fr')->inDarkMode()
        ->assertSee('Connecter ce téléphone')
        ->assertNoSmoke();
});
