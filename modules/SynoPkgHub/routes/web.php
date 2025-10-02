<?php

use Illuminate\Support\Facades\Route;
use Modules\SynoPkgHub\Filament\Pages\Welcome;
use Modules\SynoPkgHub\Filament\SynoPkgHubPages;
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
    Route::get('/catalog', [CatalogController::class, 'getPackages'])->name('synopkg.list');
    Route::get('/catalog/{filename}', [CatalogController::class, 'getPackage'])->name('synopkg.download');
});

SynoPkgHubPages::routes();
