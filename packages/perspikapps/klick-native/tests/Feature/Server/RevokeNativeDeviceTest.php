<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Perspikapps\KlickNative\Actions\RevokeNativeDevice;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Events\NativeDeviceRevoked;
use Perspikapps\KlickNative\Models\NativeDevice;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('deletes every token and disables refresh', function () {
    Event::fake([NativeDeviceRevoked::class]);
    $device = NativeDevice::factory()->create(['refresh_token_hash' => str_repeat('a', 64), 'push_token' => 'fcm']);
    $device->createToken('klick-native');

    app(RevokeNativeDevice::class)->handle($device, RevocationReason::Manager);

    $device->refresh();
    expect($device->isRevoked())->toBeTrue()
        ->and($device->revoked_reason)->toBe(RevocationReason::Manager)
        ->and($device->refresh_token_hash)->toBeNull()
        ->and($device->push_token)->toBeNull()
        ->and($device->tokens()->count())->toBe(0);

    Event::assertDispatchedTimes(NativeDeviceRevoked::class, 1);
});

it('is idempotent', function () {
    Event::fake([NativeDeviceRevoked::class]);
    $device = NativeDevice::factory()->revoked()->create();

    app(RevokeNativeDevice::class)->handle($device, RevocationReason::SignedOut);

    expect($device->fresh()->revoked_reason)->toBe(RevocationReason::Manager);
    Event::assertNotDispatched(NativeDeviceRevoked::class);
});
