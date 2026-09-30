<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Validation\ValidationException;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\ApiClient;
use Perspikapps\KlickNative\Models\EnrollmentCode;

/**
 * Device side of QR pairing: redeem the code and keep the credentials.
 */
class EnrollThisDevice
{
    public function __construct(
        protected ApiClient $client,
        protected CapabilityManager $capabilities,
        protected StoreDeviceCredentials $store,
    ) {}

    public function handle(string $code): void
    {
        $code = EnrollmentCode::normalize($code);

        if (strlen($code) < 8) {
            throw ValidationException::withMessages(['code' => __('Enter the code shown by your manager.')]);
        }

        $response = $this->client->public('POST', '/native/devices/enroll', [
            'code' => $code,
            'device' => $this->capabilities->deviceInfo()->info()->toArray(),
        ]);

        if (! $response->successful()) {
            throw ValidationException::withMessages(['code' => $response->json('error.message') ?? __('This code is invalid or has expired.')]);
        }

        $this->store->handle((array) $response->json());
    }
}
