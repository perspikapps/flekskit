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
    // revoked tokens 404. DSM Package Center issues its catalog request as
    // POST; a stray GET (e.g. a browser visiting the link) redirects home
    // instead of validating the token or serving the feed.
    Route::get('/catalog/{token}', [CatalogController::class, 'redirectToWelcome'])->name('synopkg.catalog');
    Route::post('/catalog/{token}', [CatalogController::class, 'index']);
    Route::get('/catalog/{token}/download/{build}', [CatalogController::class, 'download'])->name('synopkg.download');
});
