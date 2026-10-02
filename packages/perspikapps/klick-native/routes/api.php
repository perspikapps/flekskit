<?php

use Illuminate\Support\Facades\Route;
use Perspikapps\KlickNative\Http\Controllers\Api\CurrentDeviceController;
use Perspikapps\KlickNative\Http\Controllers\Api\EnrollDeviceController;
use Perspikapps\KlickNative\Http\Controllers\Api\LoginDeviceController;
use Perspikapps\KlickNative\Http\Controllers\Api\PingController;
use Perspikapps\KlickNative\Http\Controllers\Api\PushTokenController;
use Perspikapps\KlickNative\Http\Controllers\Api\RefreshDeviceController;

/*
| Server surface: device identity API (/api/v1/native/*).
*/

Route::middleware('api')->prefix('api/v1/native')->name('api.klick-native.')->group(function () {
    Route::get('ping', PingController::class)->name('ping');

    Route::middleware(['kn.version', 'kn.body-limit:16'])->group(function () {
        Route::post('devices/enroll', EnrollDeviceController::class)->middleware('throttle:klick-native-enroll')->name('devices.enroll');
        Route::post('devices/login', LoginDeviceController::class)->middleware('throttle:klick-native-login')->name('devices.login');
        // Replay-safe: a retry after a lost response gets the same new tokens
        // instead of looking like refresh token reuse (which revokes).
        Route::post('devices/refresh', RefreshDeviceController::class)->middleware(['throttle:klick-native-refresh', 'kn.signed', 'kn.idempotent:300'])->name('devices.refresh');
    });

    Route::middleware(['auth:sanctum', 'kn.binding', 'kn.version', 'kn.team'])->group(function () {
        Route::get('devices/current', [CurrentDeviceController::class, 'show'])->name('devices.current');
        Route::delete('devices/current', [CurrentDeviceController::class, 'destroy'])->middleware('kn.signed')->name('devices.revoke');
        Route::put('devices/current/push-token', PushTokenController::class)->middleware(['kn.signed', 'kn.body-limit:8'])->name('devices.push-token');
    });
});
