<?php

use Illuminate\Support\Facades\Route;
use Modules\Adikt\Http\Controllers\AdDisplayController;
use Modules\Adikt\Http\Controllers\TokenController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Token registration and management (authenticated)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('register', [TokenController::class, 'register'])->name('register');
    Route::get('track', [TokenController::class, 'index'])->name('track');
    Route::post('track/{id}/refresh', [TokenController::class, 'refresh'])->name('track.refresh');
    Route::post('track/{id}/revoke', [TokenController::class, 'revoke'])->name('track.revoke');
});

// Ad display (public, no robots)
Route::get('{token}', [AdDisplayController::class, 'show'])
    ->where('token', 'tok_[a-zA-Z0-9]+')
    ->name('display');

// Click tracking (public)
Route::get('click', [AdDisplayController::class, 'click'])->name('click');
