<?php

/**
 * GitKlue API routes.
 *
 * @description The Paddle webhook endpoint. It is public by necessity and is
 *              authenticated by HMAC signature, not by session or token.
 */

use Illuminate\Support\Facades\Route;
use Modules\GitKlue\Http\Controllers\PaddleWebhookController;

Route::prefix('gitklue')->name('gitklue.')->group(function () {
    Route::post('paddle-webhook', PaddleWebhookController::class)
        ->middleware('throttle:60,1')
        ->name('paddle.webhook');
});
