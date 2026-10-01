<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Perspikapps\KlickNative\Actions\AuthenticateDeviceUser;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;
use Perspikapps\KlickNative\Support\TwoFactorChallenge;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->surface = new TestSurface;
    app(SurfaceRegistry::class)->register($this->surface);
    $this->user = User::factory()->withPersonalTeam()->create(['password' => bcrypt('secret-password')]);
    $this->device = new DeviceInfo((string) Str::uuid(), Platform::Android);
    $this->authenticate = fn (array $args) => app(AuthenticateDeviceUser::class)->handle(...[...$args, 'device' => $this->device]);
});

function kn_expect_error(Closure $call, ErrorCode $code, int $status): void
{
    expect($call)->toThrow(fn (DeviceApiException $e) => expect($e->errorCode)->toBe($code)->and($e->status)->toBe($status));
}

it('pairs a device to the user for the only eligible team', function () {
    $result = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);

    expect($result)->toBeInstanceOf(IssuedDeviceCredentials::class)
        ->and($result->device->subject->is($this->user))->toBeTrue()
        ->and($result->device->team_id)->toBe($this->user->currentTeam->id)
        ->and($result->abilities)->toBe(['native:test']);
});

it('matches the email case-insensitively', function () {
    $result = ($this->authenticate)(['email' => strtoupper($this->user->email), 'password' => 'secret-password']);

    expect($result)->toBeInstanceOf(IssuedDeviceCredentials::class);
});

it('rejects a wrong password and an unknown email identically', function (string $email, string $password) {
    kn_expect_error(fn () => ($this->authenticate)(['email' => $email === 'known' ? $this->user->email : $email, 'password' => $password]), ErrorCode::InvalidCredentials, 401);
})->with([
    'wrong password' => ['known', 'nope'],
    'unknown email' => ['nobody@example.com', 'secret-password'],
]);

it('refuses users no surface grants access to', function () {
    $this->surface->abilities = [];

    kn_expect_error(fn () => ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']), ErrorCode::SurfaceNotAvailable, 403);
});

it('asks which team when several are eligible, then honours the choice', function () {
    $other = Team::factory()->create();
    $other->users()->attach($this->user, ['role' => 'editor']);

    expect(fn () => ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']))
        ->toThrow(fn (DeviceApiException $e) => expect($e->errorCode)->toBe(ErrorCode::TeamSelectionRequired)
            ->and(collect($e->extra['teams'])->pluck('id')->sort()->values()->all())->toBe(collect([$this->user->currentTeam->id, $other->id])->sort()->values()->all()));

    $result = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password', 'teamId' => $other->id]);

    expect($result->device->team_id)->toBe($other->id);
});

it('only offers the teams a surface grants', function () {
    $other = Team::factory()->create();
    $other->users()->attach($this->user, ['role' => 'editor']);
    $this->surface->teams = [$other->id];

    $result = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);

    expect($result->device->team_id)->toBe($other->id);
});

describe('two factor authentication', function () {
    beforeEach(function () {
        $this->secret = (new Google2FA)->generateSecretKey();
        $this->user->forceFill([
            'two_factor_secret' => encrypt($this->secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-one-1', 'recovery-code-two-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
    });

    it('challenges after the password, then pairs with a valid code', function () {
        $challenge = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);
        expect($challenge)->toBeInstanceOf(TwoFactorChallenge::class);

        $result = ($this->authenticate)(['challengeId' => $challenge->id, 'code' => (new Google2FA)->getCurrentOtp($this->secret)]);

        expect($result)->toBeInstanceOf(IssuedDeviceCredentials::class);
    });

    it('accepts a recovery code once', function () {
        $challenge = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);

        ($this->authenticate)(['challengeId' => $challenge->id, 'recoveryCode' => 'recovery-code-one-1']);

        expect($this->user->fresh()->recoveryCodes())->not->toContain('recovery-code-one-1');
    });

    it('spends a recovery code once, even across sign-in attempts', function () {
        $first = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);
        $second = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);

        ($this->authenticate)(['challengeId' => $first->id, 'recoveryCode' => 'recovery-code-two-2']);

        kn_expect_error(fn () => ($this->authenticate)(['challengeId' => $second->id, 'recoveryCode' => 'recovery-code-two-2']), ErrorCode::TwoFactorInvalid, 422);
    });

    it('rejects a wrong code and keeps the challenge open', function () {
        $challenge = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);

        kn_expect_error(fn () => ($this->authenticate)(['challengeId' => $challenge->id, 'code' => '000000']), ErrorCode::TwoFactorInvalid, 422);

        expect(($this->authenticate)(['challengeId' => $challenge->id, 'code' => (new Google2FA)->getCurrentOtp($this->secret)]))
            ->toBeInstanceOf(IssuedDeviceCredentials::class);
    });

    it('lets a user in several teams pick one after the second factor', function () {
        $other = Team::factory()->create();
        $other->users()->attach($this->user, ['role' => 'editor']);
        $challenge = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);

        kn_expect_error(fn () => ($this->authenticate)(['challengeId' => $challenge->id, 'code' => (new Google2FA)->getCurrentOtp($this->secret)]), ErrorCode::TeamSelectionRequired, 409);

        $result = ($this->authenticate)(['challengeId' => $challenge->id, 'teamId' => $other->id]);
        expect($result->device->team_id)->toBe($other->id);

        kn_expect_error(fn () => ($this->authenticate)(['challengeId' => $challenge->id, 'teamId' => $other->id]), ErrorCode::TwoFactorInvalid, 401);
    });

    it('binds the challenge to the device that started it', function () {
        $challenge = ($this->authenticate)(['email' => $this->user->email, 'password' => 'secret-password']);
        $this->device = new DeviceInfo((string) Str::uuid(), Platform::Ios);

        kn_expect_error(fn () => ($this->authenticate)(['challengeId' => $challenge->id, 'code' => (new Google2FA)->getCurrentOtp($this->secret)]), ErrorCode::TwoFactorInvalid, 401);
    });
});
