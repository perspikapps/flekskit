<?php

namespace Perspikapps\KlickNative\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Perspikapps\KlickNative\Actions\RevokeNativeDevice;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Models\NativeDevice;

class CurrentDeviceController
{
    public function show(Request $request): JsonResponse
    {
        /** @var NativeDevice $device */
        $device = $request->user();

        return response()->json([
            'device_uuid' => $device->uuid,
            'team_id' => $device->team_id,
            'abilities' => $device->abilities ?? [],
            'platform' => $device->platform->value,
            'integrity' => $device->integrity_status->value,
            'server_time' => now()->toIso8601ZuluString(),
        ]);
    }

    public function destroy(Request $request, RevokeNativeDevice $revoke): Response
    {
        $revoke->handle($request->user(), RevocationReason::SignedOut);

        return response()->noContent();
    }
}
