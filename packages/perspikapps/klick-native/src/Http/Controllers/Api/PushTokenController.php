<?php

namespace Perspikapps\KlickNative\Http\Controllers\Api;

use Illuminate\Http\Response;
use Perspikapps\KlickNative\Actions\UpdateDevicePushToken;
use Perspikapps\KlickNative\Http\Requests\PushTokenRequest;

class PushTokenController
{
    public function __invoke(PushTokenRequest $request, UpdateDevicePushToken $update): Response
    {
        $update->handle($request->user(), $request->validated('token'));

        return response()->noContent();
    }
}
