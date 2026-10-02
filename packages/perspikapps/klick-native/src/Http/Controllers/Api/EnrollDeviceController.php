<?php

namespace Perspikapps\KlickNative\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Perspikapps\KlickNative\Actions\RedeemEnrollmentCode;
use Perspikapps\KlickNative\Http\Requests\EnrollDeviceRequest;

class EnrollDeviceController
{
    public function __invoke(EnrollDeviceRequest $request, RedeemEnrollmentCode $redeem): JsonResponse
    {
        return response()->json($redeem->handle($request->validated('code'), $request->deviceInfo())->toArray(), 201);
    }
}
