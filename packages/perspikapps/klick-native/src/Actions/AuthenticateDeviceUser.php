<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;
use Perspikapps\KlickNative\Support\TwoFactorChallenge;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;

/**
 * Sign a team member in on a device: password, then (when enabled) the
 * Fortify second factor, then the team whose surfaces grant abilities.
 *
 * Step 1: handle(email, password, device)            → TwoFactorChallenge | credentials
 * Step 2: handle(challengeId: ..., code: ..., device) → credentials
 */
class AuthenticateDeviceUser
{
    public function __construct(
        protected SurfaceRegistry $surfaces,
        protected RegisterNativeDevice $register,
    ) {}

    public function handle(
        DeviceInfo $device,
        ?string $email = null,
        ?string $password = null,
        ?string $challengeId = null,
        ?string $code = null,
        ?string $recoveryCode = null,
        ?int $teamId = null,
    ): IssuedDeviceCredentials|TwoFactorChallenge {
        $user = $challengeId !== null
            ? $this->completeChallenge($challengeId, $device, $code, $recoveryCode)
            : $this->checkPassword((string) $email, (string) $password);

        if ($challengeId === null && $this->requiresTwoFactor($user)) {
            return $this->challenge($user, $device);
        }

        [$team, $abilities] = $this->resolveTeam($user, $teamId);

        if ($challengeId !== null) {
            Cache::forget("klick-native:2fa:{$challengeId}");
        }

        return $this->register->handle($user, $device, $abilities, $team?->getKey());
    }

    protected function checkPassword(string $email, string $password): Model&Authenticatable
    {
        $model = config('auth.providers.users.model');
        $user = $model::query()->where('email', Str::lower(trim($email)))->first();

        // Hash even for unknown emails so response time does not reveal accounts.
        static $dummy;
        $dummy ??= Hash::make(Str::random(32));
        $valid = Hash::check($password, $user?->getAuthPassword() ?: $dummy);

        if ($user === null || ! $valid) {
            throw DeviceApiException::make(ErrorCode::InvalidCredentials, 401, __('These credentials do not match our records.'));
        }

        return $user;
    }

    protected function requiresTwoFactor(Model $user): bool
    {
        return method_exists($user, 'hasEnabledTwoFactorAuthentication')
            && $user->hasEnabledTwoFactorAuthentication()
            && (! array_key_exists('two_factor_confirmed_at', $user->getAttributes()) || $user->two_factor_confirmed_at !== null);
    }

    protected function challenge(Model $user, DeviceInfo $device): TwoFactorChallenge
    {
        $ttl = (int) config('klick-native.auth.two_factor_challenge_ttl_seconds', 300);
        $id = Str::random(40);

        Cache::put("klick-native:2fa:{$id}", ['user' => $user->getKey(), 'device' => $device->uuid], $ttl);

        return new TwoFactorChallenge($id, now()->addSeconds($ttl));
    }

    protected function completeChallenge(string $id, DeviceInfo $device, ?string $code, ?string $recoveryCode): Model&Authenticatable
    {
        $pending = Cache::get("klick-native:2fa:{$id}");
        $model = config('auth.providers.users.model');
        $user = is_array($pending) && hash_equals((string) $pending['device'], $device->uuid)
            ? $model::query()->find($pending['user'])
            : null;

        if ($user === null) {
            throw DeviceApiException::make(ErrorCode::TwoFactorInvalid, 401, __('This sign-in attempt has expired. Please start again.'));
        }

        // One verification per user at a time, with fresh state read under the
        // lock: a one-time recovery code cannot be spent by two racing logins.
        try {
            return Cache::lock("klick-native:2fa-user:{$user->getKey()}", 10)->block(5, fn () => $this->verifyChallenge($id, $user, $code, $recoveryCode));
        } catch (LockTimeoutException) {
            throw DeviceApiException::make(ErrorCode::InProgress, 409, __('Another sign-in is being verified. Please try again.'));
        }
    }

    protected function verifyChallenge(string $id, Model&Authenticatable $user, ?string $code, ?string $recoveryCode): Model&Authenticatable
    {
        $pending = Cache::get("klick-native:2fa:{$id}");
        $user = $user->fresh();

        if (! is_array($pending) || $user === null) {
            throw DeviceApiException::make(ErrorCode::TwoFactorInvalid, 401, __('This sign-in attempt has expired. Please start again.'));
        }

        // A verified challenge stays usable (until it expires or the device is
        // paired) so a user in several teams can still pick one afterwards.
        if (($pending['verified'] ?? false) === true) {
            return $user;
        }

        $valid = $recoveryCode !== null
            ? $this->useRecoveryCode($user, $recoveryCode)
            : $code !== null && app(TwoFactorAuthenticationProvider::class)->verify(decrypt($user->two_factor_secret), $code);

        if (! $valid) {
            throw DeviceApiException::make(ErrorCode::TwoFactorInvalid, 422, __('The provided two factor authentication code was invalid.'));
        }

        Cache::put("klick-native:2fa:{$id}", [...$pending, 'verified' => true], (int) config('klick-native.auth.two_factor_challenge_ttl_seconds', 300));

        return $user;
    }

    protected function useRecoveryCode(Model $user, string $recoveryCode): bool
    {
        $match = collect($user->recoveryCodes())->first(fn (string $code) => hash_equals($code, $recoveryCode));

        if ($match === null) {
            return false;
        }

        $user->replaceRecoveryCode($match);

        return true;
    }

    /**
     * @return array{0: Model|null, 1: list<string>}
     */
    protected function resolveTeam(Model $user, ?int $teamId): array
    {
        /** @var Collection<int, Model|null> $teams */
        $teams = method_exists($user, 'allTeams') ? collect($user->allTeams()) : collect([null]);

        $eligible = $teams
            ->map(fn (?Model $team) => [$team, $this->surfaces->abilitiesFor($user, $team)])
            ->filter(fn (array $entry) => $entry[1] !== [])
            ->values();

        if ($teamId !== null) {
            $eligible = $eligible->filter(fn (array $entry) => $entry[0]?->getKey() === $teamId)->values();
        }

        if ($eligible->isEmpty()) {
            throw DeviceApiException::make(ErrorCode::SurfaceNotAvailable, 403, __('Your account has no access to this app.'));
        }

        if ($eligible->count() > 1) {
            throw DeviceApiException::make(ErrorCode::TeamSelectionRequired, 409, __('Choose the team to sign in to.'), [
                'teams' => $eligible->map(fn (array $entry) => ['id' => $entry[0]?->getKey(), 'name' => $entry[0]?->name])->all(),
            ]);
        }

        return $eligible->first();
    }
}
