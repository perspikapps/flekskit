<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Perspikapps\KlickNative\Actions\RegisterNativeDevice;
use Perspikapps\KlickNative\Actions\RotateDeviceTokens;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Events\NativeDeviceRevoked;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->credentials = app(RegisterNativeDevice::class)->handle(
        User::factory()->create(),
        new DeviceInfo((string) Str::uuid(), Platform::Android),
        ['native:test'],
    );
});

it('exchanges a refresh token for new tokens', function () {
    $rotated = app(RotateDeviceTokens::class)->handle($this->credentials->device, $this->credentials->refreshToken);

    expect($rotated->refreshToken)->not->toBe($this->credentials->refreshToken)
        ->and($rotated->secret)->toBeNull()
        ->and(PersonalAccessToken::findToken($this->credentials->accessToken))->toBeNull()
        ->and(PersonalAccessToken::findToken($rotated->accessToken)?->can('native:test'))->toBeTrue();
});

it('revokes the device when a replaced refresh token is presented again', function () {
    Event::fake([NativeDeviceRevoked::class]);
    $rotated = app(RotateDeviceTokens::class)->handle($this->credentials->device, $this->credentials->refreshToken);

    expect(fn () => app(RotateDeviceTokens::class)->handle($this->credentials->device, $this->credentials->refreshToken))
        ->toThrow(fn (DeviceApiException $e) => expect($e->errorCode)->toBe(ErrorCode::RefreshReuseDetected));

    $device = $this->credentials->device->fresh();
    expect($device->isRevoked())->toBeTrue()
        ->and($device->revoked_reason)->toBe(RevocationReason::RefreshReuse)
        ->and(PersonalAccessToken::findToken($rotated->accessToken))->toBeNull();

    Event::assertDispatched(NativeDeviceRevoked::class, fn ($e) => $e->reason === RevocationReason::RefreshReuse);
});

it('refuses an unknown or expired refresh token without revoking', function (Closure $prepare, string $token) {
    $prepare($this->credentials->device);

    expect(fn () => app(RotateDeviceTokens::class)->handle($this->credentials->device, $token === 'valid' ? $this->credentials->refreshToken : $token))
        ->toThrow(fn (DeviceApiException $e) => expect($e->errorCode)->toBe(ErrorCode::RefreshInvalid));

    expect($this->credentials->device->fresh()->isRevoked())->toBeFalse();
})->with([
    'unknown token' => [fn ($device) => null, str_repeat('x', 64)],
    'expired token' => [fn ($device) => $device->forceFill(['refresh_expires_at' => now()->subDay()])->save(), 'valid'],
]);

it('refuses to refresh a revoked device', function () {
    $this->credentials->device->forceFill(['revoked_at' => now()])->save();

    app(RotateDeviceTokens::class)->handle($this->credentials->device, $this->credentials->refreshToken);
})->throws(DeviceApiException::class, 'This device has been signed out.');
