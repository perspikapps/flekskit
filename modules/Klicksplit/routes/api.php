<?php

use Illuminate\Support\Facades\Route;
use Modules\Klicksplit\Http\Controllers\TokenController;

// Authenticated by the GitHub Actions OIDC token in the bearer header, not by Sanctum.
Route::post('klicksplit/token', TokenController::class)->middleware('throttle:30,1');
