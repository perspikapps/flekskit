<?php

use Illuminate\Support\Facades\Route;
use Modules\Taskadabra\Filament\Pages\Welcome;
use Modules\Taskadabra\Http\Controllers\TaskadabraController;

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
    Route::get('/', Welcome::class)->name('taskadabra.index');
    //Route::resource('taskadabra', TaskadabraController::class)->names('taskadabra');
});
