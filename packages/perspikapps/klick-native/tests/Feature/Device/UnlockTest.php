<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Native\Mobile\Events\Biometric\Completed;
use Perspikapps\KlickNative\Actions\ClearDeviceCredentials;
use Perspikapps\KlickNative\Actions\CompleteBiometricUnlock;
use Perspikapps\KlickNative\Actions\SetDevicePin;
use Perspikapps\KlickNative\Actions\StartBiometricUnlock;
use Perspikapps\KlickNative\Actions\StoreDeviceCredentials;
use Perspikapps\KlickNative\Actions\UnlockWithPin;
use Perspikapps\KlickNative\Client\DeviceCredentials;
use Perspikapps\KlickNative\Models\KvEntry;
use Perspikapps\KlickNative\Models\OutboxItem;
use Perspikapps\KlickNative\Support\DeviceSession;
use Perspikapps\KlickNative\Testing\InteractsWithMobileSurface;
use Tests\TestCase;

uses(TestCase::class, InteractsWithMobileSurface::class);

beforeEach(function () {
    $this->capabilities = $this->bootMobileSurface();
    $this->startSession();
    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|access', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 'secret', 'team_id' => 4, 'abilities' => ['a', 'b']]);
});

afterEach(fn () => $this->restoreServerSurface());

it('stores credentials in the secure store only', function () {
    $credentials = app(DeviceCredentials::class);

    expect($credentials->exists())->toBeTrue()
        ->and($credentials->teamId())->toBe(4)
        ->and($credentials->abilities())->toBe(['a', 'b']);
    $this->capabilities->secureStore()->assertHas('klick-native.device_secret');
    expect(KvEntry::count())->toBe(0);
});

it('rejects weak PINs', function (string $pin) {
    app(SetDevicePin::class)->handle($pin);
})->with(['12345', '111111', 'abcdef', '1234567890123'])->throws(ValidationException::class);

it('unlocks with the right PIN and locks again after the idle timeout', function () {
    app(SetDevicePin::class)->handle('482916');

    expect(app(UnlockWithPin::class)->handle('482916'))->toBeTrue()
        ->and(app(DeviceSession::class)->isUnlocked())->toBeTrue();

    $this->travel(config('klick-native.auth.unlock_idle_seconds') + 1)->seconds();

    expect(app(DeviceSession::class)->isUnlocked())->toBeFalse();
});

it('wipes the device after too many wrong PINs', function () {
    app(SetDevicePin::class)->handle('482916');
    OutboxItem::create(['idempotency_key' => 'k1', 'stream' => 's', 'method' => 'POST', 'endpoint' => '/x', 'status' => 'pending']);

    foreach (range(1, 4) as $attempt) {
        expect(fn () => app(UnlockWithPin::class)->handle('000000'))->toThrow(ValidationException::class);
    }

    expect(fn () => app(UnlockWithPin::class)->handle('000000'))->toThrow(ValidationException::class, 'Too many attempts');
    expect(app(DeviceCredentials::class)->exists())->toBeFalse()
        ->and(OutboxItem::count())->toBe(0);
});

it('unlocks when the biometric prompt of this session succeeds', function () {
    $id = app(StartBiometricUnlock::class)->handle();

    expect(app(CompleteBiometricUnlock::class)->handle($id))->toBeNull();

    event(new Completed(true, $id));

    expect(app(CompleteBiometricUnlock::class)->handle($id))->toBeTrue()
        ->and(app(DeviceSession::class)->isUnlocked())->toBeTrue();
});

it('ignores biometric results of another prompt', function () {
    $id = app(StartBiometricUnlock::class)->handle();
    Cache::put('klick-native:biometric:klick-native-unlock-forged', true);

    expect(app(CompleteBiometricUnlock::class)->handle('klick-native-unlock-forged'))->toBeFalse()
        ->and(app(DeviceSession::class)->isUnlocked())->toBeFalse();
});

it('does not prompt when biometrics are unavailable', function () {
    $this->capabilities->biometrics()->available = false;

    expect(app(StartBiometricUnlock::class)->handle())->toBeNull();
});

it('clears credentials, PIN, cache and outbox', function () {
    app(SetDevicePin::class)->handle('482916');
    KvEntry::write('api:/me', ['x' => 1]);

    app(ClearDeviceCredentials::class)->handle();

    expect(app(DeviceCredentials::class)->exists())->toBeFalse()
        ->and($this->capabilities->secureStore()->get('klick-native.pin_hash'))->toBeNull()
        ->and(KvEntry::count())->toBe(0);
});
