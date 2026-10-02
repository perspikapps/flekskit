<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Perspikapps\KlickNative\Actions\UpdateDevicePushToken;
use Perspikapps\KlickNative\Models\NativeDevice;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('stores the push token encrypted and clears it on blank', function () {
    $device = NativeDevice::factory()->create();

    app(UpdateDevicePushToken::class)->handle($device, 'fcm-token-123');
    expect($device->fresh()->push_token)->toBe('fcm-token-123')
        ->and(DB::table('klick_native_devices')->value('push_token'))->not->toBe('fcm-token-123');

    app(UpdateDevicePushToken::class)->handle($device, '');
    expect($device->fresh()->push_token)->toBeNull();
});
