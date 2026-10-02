<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Perspikapps\KlickNative\Actions\IssueEnrollmentCode;
use Perspikapps\KlickNative\Actions\RedeemEnrollmentCode;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->subject = User::factory()->create();
    $this->issued = app(IssueEnrollmentCode::class)->handle($this->subject, ['native:test'], teamId: 5);
    $this->device = new DeviceInfo((string) Str::uuid(), Platform::Ios);
});

it('pairs the device with the code subject and burns the code', function () {
    $credentials = app(RedeemEnrollmentCode::class)->handle($this->issued->formatted(), $this->device);

    expect($credentials->device->subject->is($this->subject))->toBeTrue()
        ->and($credentials->device->team_id)->toBe(5)
        ->and($credentials->abilities)->toBe(['native:test'])
        ->and($this->issued->model->fresh()->used_at)->not->toBeNull()
        ->and($this->issued->model->fresh()->device_id)->toBe($credentials->device->id);
});

it('refuses a code that cannot be redeemed', function (Closure $spoil) {
    $spoil($this->issued);

    expect(fn () => app(RedeemEnrollmentCode::class)->handle($this->issued->code, $this->device))
        ->toThrow(fn (DeviceApiException $e) => expect($e->errorCode)->toBe(ErrorCode::EnrollmentInvalid)->and($e->status)->toBe(422));
})->with([
    'already used' => [fn ($issued) => $issued->model->forceFill(['used_at' => now()])->save()],
    'expired' => [fn ($issued) => $issued->model->forceFill(['expires_at' => now()->subMinute()])->save()],
    'revoked' => [fn ($issued) => $issued->model->forceFill(['revoked_at' => now()])->save()],
]);

it('refuses an unknown code with the same error', function () {
    expect(fn () => app(RedeemEnrollmentCode::class)->handle('ZZZZZ-ZZZZZ', $this->device))
        ->toThrow(DeviceApiException::class, 'This code is invalid or has expired.');
});

it('cannot be redeemed twice', function () {
    app(RedeemEnrollmentCode::class)->handle($this->issued->code, $this->device);

    app(RedeemEnrollmentCode::class)->handle($this->issued->code, new DeviceInfo((string) Str::uuid(), Platform::Android));
})->throws(DeviceApiException::class);
