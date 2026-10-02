<?php

namespace Perspikapps\KlickNative\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'server_time' => now()->toIso8601ZuluString(),
            'min_app_version' => config('klick-native.api.min_app_version'),
        ]);
    }
}
