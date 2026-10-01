<?php

use Native\Mobile\Testing\FakeBridge;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Drivers\NativeBiometrics;
use Perspikapps\KlickNative\Capabilities\Drivers\NativeConnectivity;
use Perspikapps\KlickNative\Capabilities\Drivers\NativeDeviceInfoProvider;
use Perspikapps\KlickNative\Capabilities\Drivers\NativeLocationProvider;
use Perspikapps\KlickNative\Capabilities\Drivers\NativePushTokenProvider;
use Perspikapps\KlickNative\Capabilities\Drivers\NativeSecureStore;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Support\LocationOptions;
use Perspikapps\KlickNative\Support\NativeRuntime;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->bridge = FakeBridge::enable();
    app(CapabilityManager::class)->forget();
});

afterEach(fn () => FakeBridge::disable());

it('detects the native runtime and prefers native drivers', function () {
    $capabilities = app(CapabilityManager::class);

    expect(NativeRuntime::isRunning())->toBeTrue()
        ->and($capabilities->location())->toBeInstanceOf(NativeLocationProvider::class)
        ->and($capabilities->secureStore())->toBeInstanceOf(NativeSecureStore::class)
        ->and($capabilities->biometrics())->toBeInstanceOf(NativeBiometrics::class)
        ->and($capabilities->push())->toBeInstanceOf(NativePushTokenProvider::class)
        ->and($capabilities->connectivity())->toBeInstanceOf(NativeConnectivity::class)
        ->and($capabilities->deviceInfo())->toBeInstanceOf(NativeDeviceInfoProvider::class);
});

it('starts a native background location watch', function () {
    $id = app(NativeLocationProvider::class)->start(new LocationOptions(intervalMs: 5000, minDistanceMeters: 20));

    $this->bridge->assertCalled('Geolocation.StartBackgroundWatch', fn (array $params) => $params['id'] === $id
        && $params['interval'] === 5000
        && (float) $params['minDistance'] === 20.0
        && $params['fineAccuracy'] === true);
});

it('drains buffered fixes by cursor and trims them', function () {
    $this->bridge->respondTo('Geolocation.DrainWatchBuffer', ['fixes' => [
        ['latitude' => 48.85, 'longitude' => 2.35, 'accuracy' => 5, 'speed' => 12.5, 'heading' => 90, 'timestamp' => 1790000000000],
        ['latitude' => 48.86, 'longitude' => 2.36, 'accuracy' => -1, 'speed' => -1, 'timestamp' => 1790000005000],
        ['garbage' => true],
    ], 'cursor' => 512, 'size' => 512]);

    $provider = app(NativeLocationProvider::class);
    $result = $provider->drain('watch-1', 0);
    $provider->trim('watch-1', $result->cursor);

    expect($result->cursor)->toBe(512)
        ->and($result->fixes)->toHaveCount(2)
        ->and($result->fixes[0]->speed)->toBe(12.5)
        ->and($result->fixes[0]->recordedAt->getTimestamp())->toBe(1790000000)
        ->and($result->fixes[1]->accuracy)->toBeNull()
        ->and($result->fixes[1]->speed)->toBeNull();

    $this->bridge->assertCalled('Geolocation.TrimWatchBuffer', fn (array $params) => $params['upTo'] === 512);
});

it('resumes a background watch that outlived the PHP process', function () {
    $this->bridge->respondTo('Geolocation.BackgroundWatchStatus', ['active' => true, 'id' => 'watch-9', 'bufferBytes' => 10]);

    expect(app(NativeLocationProvider::class)->activeStream())->toBe('watch-9');
});

it('stores secrets in the OS keystore', function () {
    $this->bridge->respondTo('SecureStorage.Set', ['success' => true]);
    $this->bridge->respondTo('SecureStorage.Get', ['value' => 'token']);

    $store = app(NativeSecureStore::class);

    expect($store->put('klick-native.access_token', 'token'))->toBeTrue();
    $this->bridge->assertCalled('SecureStorage.Set', fn ($p) => $p['key'] === 'klick-native.access_token' && $p['value'] === 'token');
});

it('reads connectivity, push token and device info from the bridge', function () {
    $this->bridge->respondTo('Network.Status', ['connected' => false, 'type' => 'none']);
    $this->bridge->respondTo('PushNotification.GetToken', ['token' => 'apns-123']);
    $this->bridge->respondTo('Device.GetInfo', ['info' => json_encode(['platform' => 'ios', 'osVersion' => '18.1', 'model' => 'iPhone15,2'])]);
    $this->bridge->respondTo('SecureStorage.Get', ['value' => null]);
    $this->bridge->respondTo('SecureStorage.Set', ['success' => true]);

    $info = app(NativeDeviceInfoProvider::class)->info();

    expect(app(NativeConnectivity::class)->isOnline())->toBeFalse()
        ->and(app(NativePushTokenProvider::class)->token())->toBe('apns-123')
        ->and($info->platform)->toBe(Platform::Ios)
        ->and($info->osVersion)->toBe('18.1')
        ->and($info->uuid)->toBeUuid();
});

it('prompts for biometrics with a correlation id', function () {
    expect(app(NativeBiometrics::class)->prompt('klick-native-unlock-abc'))->toBe('klick-native-unlock-abc');
});

it('asks for notification permission exactly once', function () {
    app(NativePushTokenProvider::class)->requestPermission();

    $this->bridge->assertCalledTimes('PushNotification.RequestPermission', 1);
});
