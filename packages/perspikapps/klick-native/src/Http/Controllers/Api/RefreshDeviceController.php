<?php

namespace Perspikapps\KlickNative\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Perspikapps\KlickNative\Actions\RotateDeviceTokens;
use Perspikapps\KlickNative\Http\Requests\RefreshDeviceRequest;
use Perspikapps\KlickNative\Models\NativeDevice;

class RefreshDeviceController
{
    public function __invoke(RefreshDeviceRequest $request, RotateDeviceTokens $rotate): JsonResponse
    {
        // kn.signed already proved possession of this device's secret.
        $device = NativeDevice::query()->where('uuid', (string) $request->header('X-KN-Device'))->firstOrFail();

        return response()->json($rotate->handle($device, $request->validated('refresh_token'))->toArray());
    }
}
