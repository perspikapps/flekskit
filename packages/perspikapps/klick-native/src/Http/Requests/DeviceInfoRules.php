<?php

namespace Perspikapps\KlickNative\Http\Requests;

use Illuminate\Validation\Rule;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Support\DeviceInfo;

/**
 * Validation of the "device" object sent by enroll / login.
 */
trait DeviceInfoRules
{
    /**
     * @return array<string, mixed>
     */
    protected function deviceRules(): array
    {
        return [
            'device' => ['required', 'array'],
            'device.uuid' => ['required', 'uuid'],
            'device.platform' => ['required', Rule::enum(Platform::class)],
            'device.os_version' => ['nullable', 'string', 'max:32'],
            'device.app_version' => ['nullable', 'string', 'max:32'],
            'device.model' => ['nullable', 'string', 'max:120'],
            'device.name' => ['nullable', 'string', 'max:120'],
            'device.locale' => ['nullable', 'string', 'max:12'],
        ];
    }

    public function deviceInfo(): DeviceInfo
    {
        return DeviceInfo::fromArray($this->validated('device'));
    }
}
