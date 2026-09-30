<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Perspikapps\KlickNative\Models\NativeDevice;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pin spatie/laravel-permission's team (teams mode) to the device's team,
 * and add the device to the log context.
 */
class SetPermissionTeamFromDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = $request->user();

        if ($device instanceof NativeDevice) {
            if (class_exists(PermissionRegistrar::class)) {
                app(PermissionRegistrar::class)->setPermissionsTeamId($device->team_id);
            }

            Context::add('device', $device->uuid);
        }

        return $next($request);
    }
}
