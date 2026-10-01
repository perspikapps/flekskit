<?php

use Illuminate\Support\Facades\Http;
use Perspikapps\KlickNative\Actions\CompleteOnboardingStep;
use Perspikapps\KlickNative\Actions\EnqueueOutboxItem;
use Perspikapps\KlickNative\Actions\SetDevicePin;
use Perspikapps\KlickNative\Actions\StoreDeviceCredentials;
use Perspikapps\KlickNative\Client\DeviceCredentials;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Support\LocationOptions;
use Perspikapps\KlickNative\Support\OnboardingStep;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Testing\InteractsWithMobileSurface;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use Tests\TestCase;

uses(TestCase::class, InteractsWithMobileSurface::class);

beforeEach(function () {
    $this->capabilities = $this->bootMobileSurface();
    config()->set('klick-native.api.base_url', 'https://fleet.test');
    $this->surface = new TestSurface;
    app(SurfaceRegistry::class)->register($this->surface);
});

afterEach(fn () => $this->restoreServerSurface());

function kn_pair_and_unlock(TestCase $test): void
{
    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's']);
    app(SetDevicePin::class)->handle('482916');
    $test->post(route('klick-native.unlock.pin'), ['pin' => '482916']);
}

it('sends an unpaired phone to enrollment', function () {
    $this->get(route('klick-native.home'))->assertRedirect(route('klick-native.enroll'));
    $this->get(route('klick-native.enroll'))->assertOk()->assertSee(__('Connect this phone'));
});

it('pairs with a code, then asks for a PIN, then opens the app', function () {
    Http::fake(['fleet.test/api/v1/native/devices/enroll' => Http::response([
        'device_uuid' => 'x', 'access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's', 'abilities' => ['native:test'],
    ], 201)]);

    $this->post(route('klick-native.enroll.code'), ['code' => 'abcde-fghjk'])->assertRedirect(route('klick-native.pin'));
    Http::assertSent(fn ($request) => $request['code'] === 'ABCDEFGHJK' && $request['device']['platform'] === 'android');
    expect(app(DeviceCredentials::class)->exists())->toBeTrue();

    $this->post(route('klick-native.pin.store'), ['pin' => '482916', 'pin_confirmation' => '482916'])->assertRedirect(route('klick-native.home'));
    $this->get(route('klick-native.home'))->assertRedirect(route('klick-native.diagnostics'));
});

it('shows the server error for an invalid code', function () {
    Http::fake(['fleet.test/*' => Http::response(['error' => ['code' => 'enrollment_invalid', 'message' => 'This code is invalid or has expired.']], 422)]);

    $this->from(route('klick-native.enroll'))->post(route('klick-native.enroll.code'), ['code' => 'ZZZZZZZZZZ'])
        ->assertRedirect(route('klick-native.enroll'))
        ->assertSessionHasErrors(['code' => 'This code is invalid or has expired.']);
});

it('walks through two factor and team selection when signing in', function () {
    Http::fakeSequence('fleet.test/api/v1/native/devices/login')
        ->push(['error' => ['code' => 'two_factor_required', 'challenge_id' => str_repeat('c', 40)]], 202)
        ->push(['error' => ['code' => 'team_selection_required', 'teams' => [['id' => 1, 'name' => 'North'], ['id' => 2, 'name' => 'South']]]], 409)
        ->push(['access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's'], 201);

    $this->post(route('klick-native.enroll.sign-in'), ['email' => 'driver@example.com', 'password' => 'secret'])->assertRedirect(route('klick-native.enroll'));
    $this->get(route('klick-native.enroll'))->assertSee(__('Authentication code'));

    $this->post(route('klick-native.enroll.sign-in'), ['code' => '123456'])->assertRedirect(route('klick-native.enroll'));
    $this->get(route('klick-native.enroll'))->assertSee('South');

    $this->post(route('klick-native.enroll.sign-in'), ['team_id' => 2])->assertRedirect(route('klick-native.pin'));

    Http::assertSent(fn ($request) => ($request->data()['team_id'] ?? null) === 2 && ($request->data()['challenge_id'] ?? null) === str_repeat('c', 40));
});

it('asks to unlock and returns to the intended screen', function () {
    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's']);
    app(SetDevicePin::class)->handle('482916');

    $this->get(route('klick-native.sync'))->assertRedirect(route('klick-native.unlock'));
    $this->post(route('klick-native.unlock.pin'), ['pin' => '000000'])->assertSessionHasErrors('pin');
    $this->post(route('klick-native.unlock.pin'), ['pin' => '482916'])->assertRedirect(route('klick-native.sync'));
    $this->get(route('klick-native.sync'))->assertOk();
});

it('runs pending onboarding steps before any screen', function () {
    $this->surface->steps = [new OnboardingStep('consent', 'Your privacy', 'klick-native::screens.native-only')];
    kn_pair_and_unlock($this);

    $this->get(route('klick-native.sync'))->assertRedirect(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'consent']));
    $this->get(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'consent']))->assertOk()->assertSee('Your privacy');
    $this->post(route('klick-native.onboarding.complete', ['surface' => 'test', 'step' => 'consent']))->assertRedirect(route('klick-native.home'));

    $this->get(route('klick-native.sync'))->assertOk();
});

it('takes onboarding steps strictly in order', function () {
    $this->surface->steps = [
        new OnboardingStep('consent', 'Your privacy', 'klick-native::screens.native-only'),
        new OnboardingStep('location', 'Location', 'klick-native::screens.native-only'),
    ];
    kn_pair_and_unlock($this);

    $this->get(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'location']))
        ->assertRedirect(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'consent']));
    $this->post(route('klick-native.onboarding.complete', ['surface' => 'test', 'step' => 'location']))
        ->assertRedirect(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'consent']));

    expect(CompleteOnboardingStep::pending('test', $this->surface->steps)?->key)->toBe('consent');
});

it('keeps onboarding behind pairing and unlock', function () {
    $this->surface->steps = [new OnboardingStep('consent', 'Your privacy', 'klick-native::screens.native-only')];

    $this->get(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'consent']))->assertRedirect(route('klick-native.enroll'));
    $this->post(route('klick-native.onboarding.complete', ['surface' => 'test', 'step' => 'consent']))->assertRedirect(route('klick-native.enroll'));

    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|a', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 's']);
    app(SetDevicePin::class)->handle('482916');

    $this->get(route('klick-native.onboarding', ['surface' => 'test', 'step' => 'consent']))->assertRedirect(route('klick-native.unlock'));
});

it('lists failed items and retries them', function () {
    kn_pair_and_unlock($this);
    $item = app(EnqueueOutboxItem::class)->handle('trip.1', 'POST', '/trips');
    $item->forceFill(['status' => OutboxStatus::Dead, 'last_error' => 'Trip is closed'])->save();

    $this->get(route('klick-native.sync'))->assertOk()->assertSee('Trip is closed')->assertSee(__('Retry'));
    $this->post(route('klick-native.sync.retry', $item))->assertRedirect();

    expect($item->fresh()->status)->toBe(OutboxStatus::Pending);
});

it('shows the capability drivers on the diagnostics screen', function () {
    kn_pair_and_unlock($this);

    $this->get(route('klick-native.diagnostics'))->assertOk()->assertSee('secure_store')->assertSee('array');
});

it('signs out: revokes on the server and wipes the phone', function () {
    kn_pair_and_unlock($this);
    Http::fake(['fleet.test/*' => Http::response(null, 204)]);

    $this->post(route('klick-native.sign-out'))->assertRedirect(route('klick-native.enroll'));

    Http::assertSent(fn ($request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/native/devices/current'));
    expect(app(DeviceCredentials::class)->exists())->toBeFalse();
});

it('buffers browser geolocation fixes while a stream is recording', function () {
    $this->capabilities->location()->start(new LocationOptions);

    $this->postJson(route('klick-native.browser.location'), ['fixes' => [
        ['latitude' => 48.85, 'longitude' => 2.35, 'accuracy' => 8, 'timestamp' => now()->getTimestampMs()],
    ]])->assertOk()->assertJson(['recorded' => 1, 'recording' => true]);

    $id = $this->capabilities->location()->activeStream();
    expect($this->capabilities->location()->drain($id)->fixes)->toHaveCount(1);
});
