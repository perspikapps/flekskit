<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Perspikapps\KlickNative\Actions\IssueEnrollmentCode;
use Perspikapps\KlickNative\Actions\RegisterNativeDevice;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Testing\SignsDeviceRequests;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, SignsDeviceRequests::class);

function kn_device_payload(?string $uuid = null): array
{
    return ['uuid' => $uuid ?? (string) Str::uuid(), 'platform' => 'android', 'os_version' => '15', 'app_version' => '1.0.0', 'model' => 'Pixel 7'];
}

beforeEach(function () {
    app(SurfaceRegistry::class)->register(new TestSurface);
    $this->credentials = app(RegisterNativeDevice::class)->handle(
        User::factory()->create(),
        new DeviceInfo((string) Str::uuid(), Platform::Android, appVersion: '1.0.0'),
        ['native:test'],
    );
});

it('answers ping without authentication', function () {
    $this->getJson('/api/v1/native/ping')->assertOk()->assertJsonStructure(['ok', 'server_time', 'min_app_version']);
});

describe('enrollment endpoint', function () {
    it('pairs a device with a valid code', function () {
        $issued = app(IssueEnrollmentCode::class)->handle(User::factory()->create(), ['native:test']);

        $this->postJson('/api/v1/native/devices/enroll', ['code' => $issued->formatted(), 'device' => kn_device_payload()], ['X-KN-App-Version' => '1.0.0'])
            ->assertCreated()
            ->assertJsonStructure(['device_uuid', 'access_token', 'access_expires_at', 'refresh_token', 'device_secret', 'abilities']);
    });

    it('answers invalid codes with the error envelope', function () {
        $this->postJson('/api/v1/native/devices/enroll', ['code' => 'ZZZZZ-ZZZZZ', 'device' => kn_device_payload()], ['X-KN-App-Version' => '1.0.0'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'enrollment_invalid');
    });

    it('validates the device description', function () {
        $this->postJson('/api/v1/native/devices/enroll', ['code' => 'ABCDEFGHJK', 'device' => ['uuid' => 'nope', 'platform' => 'symbian']], ['X-KN-App-Version' => '1.0.0'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['device.uuid', 'device.platform']);
    });

    it('is rate limited per ip', function () {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/native/devices/enroll', ['code' => 'ZZZZZ-ZZZZZ', 'device' => kn_device_payload()], ['X-KN-App-Version' => '1.0.0'])->assertStatus(422);
        }

        $this->postJson('/api/v1/native/devices/enroll', ['code' => 'ZZZZZ-ZZZZZ', 'device' => kn_device_payload()], ['X-KN-App-Version' => '1.0.0'])->assertStatus(429);
    });
});

describe('login endpoint', function () {
    it('pairs a team member signing in', function () {
        $user = User::factory()->withPersonalTeam()->create(['password' => bcrypt('secret-password')]);

        $this->postJson('/api/v1/native/devices/login', ['email' => $user->email, 'password' => 'secret-password', 'device' => kn_device_payload()], ['X-KN-App-Version' => '1.0.0'])
            ->assertCreated()
            ->assertJsonPath('team_id', $user->currentTeam->id);
    });

    it('rejects wrong credentials', function () {
        $this->postJson('/api/v1/native/devices/login', ['email' => 'nobody@example.com', 'password' => 'x', 'device' => kn_device_payload()], ['X-KN-App-Version' => '1.0.0'])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_credentials');
    });
});

describe('authenticated device endpoints', function () {
    it('describes the current device', function () {
        $this->deviceJson('GET', '/api/v1/native/devices/current', $this->credentials, sign: false)
            ->assertOk()
            ->assertJsonPath('device_uuid', $this->credentials->device->uuid)
            ->assertJsonPath('abilities', ['native:test']);
    });

    it('refuses a token used from another device', function () {
        $this->deviceJson('GET', '/api/v1/native/devices/current', $this->credentials, headers: ['X-KN-Device' => (string) Str::uuid()], sign: false)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'device_mismatch');
    });

    it('refuses user session tokens', function () {
        $user = User::factory()->create();

        $this->withToken($user->createToken('web')->plainTextToken)->getJson('/api/v1/native/devices/current', ['X-KN-Device' => $this->credentials->device->uuid, 'X-KN-App-Version' => '1.0.0'])
            ->assertUnauthorized();
    });

    it('stores the push token of a signed request', function () {
        $this->deviceJson('PUT', '/api/v1/native/devices/current/push-token', $this->credentials, ['token' => 'fcm-123'])->assertNoContent();

        expect($this->credentials->device->fresh()->push_token)->toBe('fcm-123');
    });

    it('signs the device out', function () {
        $this->deviceJson('DELETE', '/api/v1/native/devices/current', $this->credentials)->assertNoContent();

        expect($this->credentials->device->fresh()->revoked_reason)->toBe(RevocationReason::SignedOut);
        $this->deviceJson('GET', '/api/v1/native/devices/current', $this->credentials, sign: false)->assertUnauthorized();
    });
});

describe('request signatures', function () {
    it('rejects unsigned writes', function () {
        $this->deviceJson('PUT', '/api/v1/native/devices/current/push-token', $this->credentials, ['token' => 'x'], sign: false)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'signature_invalid');
    });

    it('rejects a tampered body', function () {
        $headers = $this->deviceHeaders($this->credentials->device, $this->credentials->accessToken, $this->credentials->secret, 'PUT', '/api/v1/native/devices/current/push-token', '{"token":"original"}');

        $this->call('PUT', '/api/v1/native/devices/current/push-token', [], [], [], $this->transformHeadersToServerVars([...$headers, 'Accept' => 'application/json', 'Content-Type' => 'application/json']), '{"token":"tampered"}')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'signature_invalid');
    });

    it('rejects a replayed nonce', function () {
        $body = '{"token":"x"}';
        $headers = [...$this->deviceHeaders($this->credentials->device, $this->credentials->accessToken, $this->credentials->secret, 'PUT', '/api/v1/native/devices/current/push-token', $body), 'Accept' => 'application/json', 'Content-Type' => 'application/json'];

        $this->call('PUT', '/api/v1/native/devices/current/push-token', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertNoContent();
        $this->call('PUT', '/api/v1/native/devices/current/push-token', [], [], [], $this->transformHeadersToServerVars($headers), $body)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'replayed');
    });

    it('rejects a request signed with a skewed clock and tells the server time', function () {
        $this->travel(-10)->minutes();
        $headers = $this->deviceHeaders($this->credentials->device, $this->credentials->accessToken, $this->credentials->secret, 'PUT', '/api/v1/native/devices/current/push-token', '{"token":"x"}');
        $this->travelBack();

        $this->call('PUT', '/api/v1/native/devices/current/push-token', [], [], [], $this->transformHeadersToServerVars([...$headers, 'Accept' => 'application/json']), '{"token":"x"}')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'clock_skew')
            ->assertJsonStructure(['error' => ['server_time']]);
    });
});

describe('token refresh endpoint', function () {
    it('rotates tokens for a signed request', function () {
        $this->deviceJson('POST', '/api/v1/native/devices/refresh', $this->credentials, ['refresh_token' => $this->credentials->refreshToken], headers: ['Authorization' => ''])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'refresh_token'])
            ->assertJsonMissingPath('device_secret');
    });

    it('replays the same answer when a refresh response was lost, instead of revoking', function () {
        $key = hash('sha256', $this->credentials->refreshToken);
        $first = $this->deviceJson('POST', '/api/v1/native/devices/refresh', $this->credentials, ['refresh_token' => $this->credentials->refreshToken], headers: ['Authorization' => '', 'Idempotency-Key' => $key])->assertOk();

        $retry = $this->deviceJson('POST', '/api/v1/native/devices/refresh', $this->credentials, ['refresh_token' => $this->credentials->refreshToken], headers: ['Authorization' => '', 'Idempotency-Key' => $key])->assertOk();

        expect($retry->json('refresh_token'))->toBe($first->json('refresh_token'))
            ->and($this->credentials->device->fresh()->isRevoked())->toBeFalse();
        $retry->assertHeader('Idempotent-Replayed', 'true');
    });

    it('still revokes when a replaced refresh token comes back after the replay window', function () {
        $key = hash('sha256', $this->credentials->refreshToken);
        $this->deviceJson('POST', '/api/v1/native/devices/refresh', $this->credentials, ['refresh_token' => $this->credentials->refreshToken], headers: ['Authorization' => '', 'Idempotency-Key' => $key])->assertOk();

        $this->travel(6)->minutes();

        $this->deviceJson('POST', '/api/v1/native/devices/refresh', $this->credentials, ['refresh_token' => $this->credentials->refreshToken], headers: ['Authorization' => '', 'Idempotency-Key' => $key])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'refresh_reuse_detected');

        expect($this->credentials->device->fresh()->isRevoked())->toBeTrue();
    });

    it('requires the device signature', function () {
        $this->deviceJson('POST', '/api/v1/native/devices/refresh', $this->credentials, ['refresh_token' => $this->credentials->refreshToken], sign: false)
            ->assertUnauthorized();
    });
});

it('requires a supported app version', function () {
    config()->set('klick-native.api.min_app_version', '2.0.0');
    config()->set('klick-native.api.store_urls.android', 'https://play.google.com/store/apps/details?id=test');

    $this->deviceJson('GET', '/api/v1/native/devices/current', $this->credentials, headers: ['X-KN-App-Version' => '1.9.9'], sign: false)
        ->assertStatus(426)
        ->assertJsonPath('error.code', 'upgrade_required')
        ->assertJsonPath('error.store_url', 'https://play.google.com/store/apps/details?id=test');
});

it('refuses oversized bodies before parsing them', function () {
    $this->deviceJson('PUT', '/api/v1/native/devices/current/push-token', $this->credentials, ['token' => str_repeat('x', 9000)])
        ->assertStatus(413)
        ->assertJsonPath('error.code', 'payload_too_large');
});

it('replays the first response of an idempotent request', function () {
    Route::middleware(['api', 'auth:sanctum', 'kn.binding', 'kn.idempotent'])->post('/api/test-idempotent', fn () => response()->json(['n' => ++$GLOBALS['kn_calls']], 201));
    $GLOBALS['kn_calls'] = 0;
    $key = (string) Str::ulid();

    $first = $this->deviceJson('POST', '/api/test-idempotent', $this->credentials, headers: ['Idempotency-Key' => $key], sign: false)->assertCreated();
    $second = $this->deviceJson('POST', '/api/test-idempotent', $this->credentials, headers: ['Idempotency-Key' => $key], sign: false)->assertCreated();

    expect($first->json('n'))->toBe(1)->and($second->json('n'))->toBe(1)->and($GLOBALS['kn_calls'])->toBe(1);
    $second->assertHeader('Idempotent-Replayed', 'true');
});

it('hides the NativePHP bridge endpoints outside the native runtime', function (string $uri) {
    $this->postJson($uri, ['event' => 'Illuminate\\Auth\\Events\\Logout', 'payload' => []])->assertNotFound();
})->with(['/_native/api/events', '/_native/api/call']);
