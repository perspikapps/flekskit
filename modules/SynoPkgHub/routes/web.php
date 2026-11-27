<?php

use Illuminate\Support\Facades\Route;
use Modules\SynoPkgHub\Filament\Pages\Welcome;
use Modules\SynoPkgHub\Http\Controllers\CatalogController;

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

Route::group([], function () {
    Route::get('/', Welcome::class)->name('welcome');

    // Team-scoped DSM Package Center catalog feed and download tracking.
    // The {token} segment is a CatalogToken's plaintext value - invalid or
    // revoked tokens 404. The synology package repository protocol has no
    // fixed HTTP method (DSM sends a GET query string; some client builds
    // POST) - both are accepted here, and CatalogRequest redirects home
    // when the DSM-specific params aren't present, e.g. a browser visit.
    // Public, token-guarded endpoints: rate limited per IP.
    Route::middleware('throttle:60,1')->group(function () {
        Route::match(['get', 'post'], '/catalog/{token}', [CatalogController::class, 'index'])->name('synopkg.catalog');
        Route::get('/catalog/{token}/download/{build}', [CatalogController::class, 'download'])->name('synopkg.download');
    });
});
