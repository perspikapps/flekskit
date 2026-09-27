<?php

use Illuminate\Support\Facades\Route;
use Modules\Kontext\Http\Controllers\CatalogController;
use Modules\Kontext\Http\Controllers\OAuth\AuthorizeController;

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/servers/{server:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('auth')->group(function () {
    Route::get('/oauth/authorize', [AuthorizeController::class, 'show'])->name('oauth.authorize');
    Route::post('/oauth/authorize', [AuthorizeController::class, 'decide'])->name('oauth.decide');
});
