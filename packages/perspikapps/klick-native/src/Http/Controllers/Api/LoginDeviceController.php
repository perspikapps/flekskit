<?php

namespace Perspikapps\KlickNative\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Perspikapps\KlickNative\Actions\AuthenticateDeviceUser;
use Perspikapps\KlickNative\Http\Requests\LoginDeviceRequest;
use Perspikapps\KlickNative\Support\TwoFactorChallenge;

class LoginDeviceController
{
    public function __invoke(LoginDeviceRequest $request, AuthenticateDeviceUser $authenticate): JsonResponse
    {
        $result = $authenticate->handle(
            device: $request->deviceInfo(),
            email: $request->validated('email'),
            password: $request->validated('password'),
            challengeId: $request->validated('challenge_id'),
            code: $request->validated('code'),
            recoveryCode: $request->validated('recovery_code'),
            teamId: $request->validated('team_id'),
        );

        return $result instanceof TwoFactorChallenge
            ? response()->json($result->toArray(), 202)
            : response()->json($result->toArray(), 201);
    }
}
