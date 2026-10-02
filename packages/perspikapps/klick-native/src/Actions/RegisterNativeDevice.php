<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Perspikapps\KlickNative\Enums\IntegrityStatus;
use Perspikapps\KlickNative\Events\NativeDeviceRegistered;
use Perspikapps\KlickNative\Models\NativeDevice;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;

/**
 * Pair a device installation with a subject and issue its credentials:
 * a short-lived Sanctum access token, a rotating refresh token and the
 * per-device secret that signs every write.
 *
 * Re-pairing the same installation (reinstall, new login) reuses its row
 * and invalidates every credential it held before.
 */
class RegisterNativeDevice
{
    public function __construct(protected IssueDeviceTokens $issueTokens) {}

    /**
     * @param  list<string>  $abilities
     */
    public function handle(Model $subject, DeviceInfo $info, array $abilities, ?int $teamId = null): IssuedDeviceCredentials
    {
        $secret = base64_encode(random_bytes(32));

        $device = DB::transaction(function () use ($subject, $info, $abilities, $teamId, $secret) {
            $device = NativeDevice::query()->where('uuid', $info->uuid)->lockForUpdate()->first() ?? new NativeDevice(['uuid' => $info->uuid]);

            if ($device->exists) {
                $device->tokens()->delete();
            }

            $device->fill([
                'team_id' => $teamId,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'abilities' => array_values(array_unique($abilities)),
                'platform' => $info->platform,
                'os_version' => $info->osVersion,
                'app_version' => $info->appVersion,
                'model' => $info->model,
                'name' => $info->name,
                'locale' => $info->locale,
                'secret' => $secret,
                'integrity_status' => IntegrityStatus::Unknown,
                'refresh_family' => (string) Str::ulid(),
                // A new pairing starts a new token family: nothing issued before
                // it may count as "reuse" of the new refresh token.
                'refresh_token_hash' => null,
                'refresh_expires_at' => null,
                'previous_refresh_token_hash' => null,
                'revoked_at' => null,
                'revoked_reason' => null,
                'last_seen_at' => now(),
            ])->save();

            return $device;
        });

        $credentials = $this->issueTokens->handle($device, secret: $secret);

        NativeDeviceRegistered::dispatch($device);

        return $credentials;
    }
}
