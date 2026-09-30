<?php

use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Drivers\ArraySecureStore;
use Perspikapps\KlickNative\Capabilities\Drivers\EncryptedFileSecureStore;
use Perspikapps\KlickNative\Capabilities\Drivers\FakeLocationProvider;
use Perspikapps\KlickNative\Capabilities\Drivers\HttpProbeConnectivity;
use Perspikapps\KlickNative\Capabilities\Drivers\NullBiometrics;
use Perspikapps\KlickNative\Capabilities\Drivers\NullPushTokenProvider;
use Perspikapps\KlickNative\Facades\KlickNative;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(fn () => app(CapabilityManager::class)->forget());

it('resolves the first supported candidate outside the native runtime', function () {
    $capabilities = app(CapabilityManager::class);

    expect($capabilities->location())->toBeInstanceOf(FakeLocationProvider::class)
        ->and($capabilities->secureStore())->toBeInstanceOf(EncryptedFileSecureStore::class)
        ->and($capabilities->biometrics())->toBeInstanceOf(NullBiometrics::class)
        ->and($capabilities->push())->toBeInstanceOf(NullPushTokenProvider::class)
        ->and($capabilities->connectivity())->toBeInstanceOf(HttpProbeConnectivity::class);
});

it('pins a driver by name', function () {
    config()->set('klick-native.capabilities.secure_store.driver', 'array');

    expect(app(CapabilityManager::class)->secureStore())->toBeInstanceOf(ArraySecureStore::class);
});

it('rejects an unknown driver name', function () {
    config()->set('klick-native.capabilities.location.driver', 'carrier-pigeon');

    app(CapabilityManager::class)->location();
})->throws(InvalidArgumentException::class);

it('fakes every capability', function () {
    KlickNative::fake();

    expect(KlickNative::secureStore())->toBeInstanceOf(ArraySecureStore::class)
        ->and(KlickNative::location())->toBeInstanceOf(FakeLocationProvider::class)
        ->and(KlickNative::deviceInfo()->info()->model)->toBe('Pixel 7');
});

it('reports which driver serves each capability and what is degraded', function () {
    $status = app(CapabilityManager::class)->fake()->status();

    expect($status)->toHaveKeys(['location', 'secure_store', 'biometrics', 'push', 'connectivity', 'device_info', 'integrity'])
        ->and($status['secure_store']->driver)->toBe('array')
        ->and($status['secure_store']->isDegraded())->toBeTrue()
        ->and($status['connectivity']->isDegraded())->toBeFalse();
});

it('refuses a driver that does not implement the capability', function () {
    app(CapabilityManager::class)->swap('location', new NullBiometrics);
})->throws(InvalidArgumentException::class);

it('keeps secrets encrypted on disk with the file fallback', function () {
    $store = app(EncryptedFileSecureStore::class);
    $store->put('klick-native.test', 'top-secret');

    $file = storage_path('app/private/klick-native/secure-store');
    expect($store->get('klick-native.test'))->toBe('top-secret')
        ->and(file_get_contents($file))->not->toContain('top-secret');

    $store->forget('klick-native.test');
    expect($store->get('klick-native.test'))->toBeNull();
});
