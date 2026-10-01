<?php

use Illuminate\Support\Facades\Route;
use Perspikapps\KlickNative\Http\Controllers\Screens\BrowserLocationController;
use Perspikapps\KlickNative\Http\Controllers\Screens\DiagnosticsController;
use Perspikapps\KlickNative\Http\Controllers\Screens\EnrollmentController;
use Perspikapps\KlickNative\Http\Controllers\Screens\OnboardingController;
use Perspikapps\KlickNative\Http\Controllers\Screens\PinController;
use Perspikapps\KlickNative\Http\Controllers\Screens\ShellController;
use Perspikapps\KlickNative\Http\Controllers\Screens\SignOutController;
use Perspikapps\KlickNative\Http\Controllers\Screens\SyncIssuesController;
use Perspikapps\KlickNative\Http\Controllers\Screens\UnlockController;

/*
| Mobile surface: the app shell screens of the kit (/klick-native/*).
*/

Route::middleware(['web', 'klick-native.locale'])->prefix('klick-native')->name('klick-native.')->group(function () {
    Route::get('enroll', [EnrollmentController::class, 'show'])->name('enroll');
    Route::post('enroll/code', [EnrollmentController::class, 'code'])->middleware('throttle:10,1')->name('enroll.code');
    Route::post('enroll/sign-in', [EnrollmentController::class, 'signIn'])->middleware('throttle:10,1')->name('enroll.sign-in');
    Route::post('enroll/restart', [EnrollmentController::class, 'restart'])->name('enroll.restart');

    Route::get('pin', [PinController::class, 'show'])->name('pin');
    Route::post('pin', [PinController::class, 'store'])->name('pin.store');

    Route::get('unlock', [UnlockController::class, 'show'])->name('unlock');
    Route::post('unlock/pin', [UnlockController::class, 'pin'])->name('unlock.pin');
    Route::post('unlock/biometric', [UnlockController::class, 'startBiometric'])->name('unlock.biometric');
    Route::get('unlock/biometric/{id}', [UnlockController::class, 'biometricStatus'])->name('unlock.biometric.status');

    Route::middleware('klick-native.unlocked:skip-onboarding')->group(function () {
        Route::get('onboarding/{surface}/{step}', [OnboardingController::class, 'show'])->name('onboarding');
        Route::post('onboarding/{surface}/{step}', [OnboardingController::class, 'complete'])->name('onboarding.complete');
    });

    Route::post('browser/location', BrowserLocationController::class)->middleware('throttle:120,1')->name('browser.location');

    Route::middleware('klick-native.unlocked')->group(function () {
        Route::get('/', ShellController::class)->name('home');
        Route::get('sync', [SyncIssuesController::class, 'index'])->name('sync');
        Route::post('sync', [SyncIssuesController::class, 'flush'])->name('sync.flush');
        Route::post('sync/{item}/retry', [SyncIssuesController::class, 'retry'])->name('sync.retry');
        Route::post('sync/{item}/discard', [SyncIssuesController::class, 'discard'])->name('sync.discard');
        Route::get('diagnostics', DiagnosticsController::class)->name('diagnostics');
        Route::post('sign-out', SignOutController::class)->name('sign-out');
    });
});
