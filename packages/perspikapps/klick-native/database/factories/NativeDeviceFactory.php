<?php

namespace Perspikapps\KlickNative\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Perspikapps\KlickNative\Enums\IntegrityStatus;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * @extends Factory<NativeDevice>
 */
class NativeDeviceFactory extends Factory
{
    protected $model = NativeDevice::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'subject_type' => (new User)->getMorphClass(),
            'subject_id' => User::factory(),
            'abilities' => ['native:test'],
            'platform' => $this->faker->randomElement([Platform::Android, Platform::Ios]),
            'os_version' => '15',
            'app_version' => '1.0.0',
            'model' => 'Pixel 7',
            'secret' => base64_encode(random_bytes(32)),
            'integrity_status' => IntegrityStatus::Unknown,
            'refresh_family' => (string) Str::ulid(),
        ];
    }

    public function revoked(RevocationReason $reason = RevocationReason::Manager): static
    {
        return $this->state(['revoked_at' => now(), 'revoked_reason' => $reason]);
    }
}
