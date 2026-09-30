<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Facades\DB;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Models\EnrollmentCode;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;

/**
 * Pair a device with the subject of an enrollment code. The code is burnt
 * in the same transaction, so two phones racing on one code cannot both win.
 * Unknown, used, revoked and expired codes fail identically.
 */
class RedeemEnrollmentCode
{
    public function __construct(protected RegisterNativeDevice $register) {}

    public function handle(string $code, DeviceInfo $info): IssuedDeviceCredentials
    {
        return DB::transaction(function () use ($code, $info) {
            $enrollment = EnrollmentCode::query()
                ->where('code_hash', EnrollmentCode::hashCode($code))
                ->lockForUpdate()
                ->first();

            if ($enrollment === null || ! $enrollment->isRedeemable() || $enrollment->subject === null) {
                throw DeviceApiException::make(ErrorCode::EnrollmentInvalid, 422, 'This code is invalid or has expired.');
            }

            $credentials = $this->register->handle($enrollment->subject, $info, $enrollment->abilities, $enrollment->team_id);

            $enrollment->forceFill(['used_at' => now(), 'device_id' => $credentials->device->id])->save();

            return $credentials;
        });
    }
}
