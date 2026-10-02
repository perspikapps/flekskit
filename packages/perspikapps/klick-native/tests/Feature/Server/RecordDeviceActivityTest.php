<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\KlickNative\Actions\RecordDeviceActivity;
use Perspikapps\KlickNative\Models\NativeDevice;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('records activity at most once a minute unless the app version changed', function () {
    $this->freezeSecond();
    $device = NativeDevice::factory()->create(['last_seen_at' => now()->subMinutes(5), 'app_version' => '1.0.0']);

    app(RecordDeviceActivity::class)->handle($device, '10.0.0.1');
    expect($device->fresh()->last_seen_at->equalTo(now()))->toBeTrue()->and($device->fresh()->last_ip)->toBe('10.0.0.1');

    $this->travel(10)->seconds();
    app(RecordDeviceActivity::class)->handle($device->fresh(), '10.0.0.2');
    expect($device->fresh()->last_ip)->toBe('10.0.0.1');

    app(RecordDeviceActivity::class)->handle($device->fresh(), '10.0.0.3', '1.1.0');
    expect($device->fresh()->app_version)->toBe('1.1.0')->and($device->fresh()->last_ip)->toBe('10.0.0.3');
});
