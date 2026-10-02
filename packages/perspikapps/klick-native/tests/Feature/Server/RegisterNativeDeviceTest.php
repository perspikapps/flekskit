<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Perspikapps\KlickNative\Actions\RegisterNativeDevice;
use Perspikapps\KlickNative\Actions\RotateDeviceTokens;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Events\NativeDeviceRegistered;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function kn_device_info(?string $uuid = null): DeviceInfo
{
    return new DeviceInfo($uuid ?? (string) Str::uuid(), Platform::Android, '15', '1.2.0', 'Pixel 7', 'Work phone', 'fr');
}

it('pairs a device and issues access, refresh and signing credentials', function () {
    Event::fake([NativeDeviceRegistered::class]);
    $user = User::factory()->create();

    $credentials = app(RegisterNativeDevice::class)->handle($user, kn_device_info(), ['native:test'], teamId: 3);
    $device = $credentials->device->fresh();

    expect($device->subject->is($user))->toBeTrue()
        ->and($device->team_id)->toBe(3)
        ->and($device->abilities)->toBe(['native:test'])
        ->and($device->platform)->toBe(Platform::Android)
        ->and($device->secret)->toBe($credentials->secret)
        ->and($device->refresh_token_hash)->toBe(hash('sha256', $credentials->refreshToken))
        ->and($credentials->accessExpiresAt->isFuture())->toBeTrue()
        ->and(PersonalAccessToken::findToken($credentials->accessToken)?->tokenable->is($device))->toBeTrue()
        ->and(PersonalAccessToken::findToken($credentials->accessToken)->can('native:test'))->toBeTrue();

    Event::assertDispatched(NativeDeviceRegistered::class, fn ($event) => $event->device->is($device));
});

it('stores the device secret encrypted', function () {
    $credentials = app(RegisterNativeDevice::class)->handle(User::factory()->create(), kn_device_info(), []);

    $raw = DB::table('klick_native_devices')->where('id', $credentials->device->id)->value('secret');

    expect($raw)->not->toBe($credentials->secret)->and(decrypt($raw, false))->toBe($credentials->secret);
});

it('re-pairing the same installation invalidates every previous credential', function () {
    $uuid = (string) Str::uuid();
    $first = app(RegisterNativeDevice::class)->handle(User::factory()->create(), kn_device_info($uuid), ['a']);
    $otherUser = User::factory()->create();

    $second = app(RegisterNativeDevice::class)->handle($otherUser, kn_device_info($uuid), ['b']);

    expect($second->device->id)->toBe($first->device->id)
        ->and($second->device->fresh()->subject->is($otherUser))->toBeTrue()
        ->and(PersonalAccessToken::findToken($first->accessToken))->toBeNull()
        ->and($second->secret)->not->toBe($first->secret)
        ->and($second->device->fresh()->refresh_token_hash)->not->toBe(hash('sha256', $first->refreshToken));
});

it('re-activates a revoked installation when it pairs again', function () {
    $uuid = (string) Str::uuid();
    $device = app(RegisterNativeDevice::class)->handle(User::factory()->create(), kn_device_info($uuid), [])->device;
    $device->forceFill(['revoked_at' => now()])->save();

    $again = app(RegisterNativeDevice::class)->handle(User::factory()->create(), kn_device_info($uuid), []);

    expect($again->device->fresh()->isRevoked())->toBeFalse();
});

it('starts a new token family when the installation pairs again', function () {
    $uuid = (string) Str::uuid();
    $first = app(RegisterNativeDevice::class)->handle(User::factory()->create(), kn_device_info($uuid), []);

    $second = app(RegisterNativeDevice::class)->handle(User::factory()->create(), kn_device_info($uuid), []);

    expect($second->device->fresh()->previous_refresh_token_hash)->toBeNull();
    expect(fn () => app(RotateDeviceTokens::class)->handle($second->device, $first->refreshToken))
        ->toThrow(DeviceApiException::class, 'Please sign in again.');
    expect($second->device->fresh()->isRevoked())->toBeFalse();
});
