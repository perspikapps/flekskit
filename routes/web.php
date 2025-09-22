<?php

use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use Laravel\Jetstream\Http\Controllers\TeamInvitationController;
use Nwidart\Modules\Facades\Module;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Use the highest priority module for the welcome route
Route::Get('/', function () {
    // Use the new macro to get the highest priority module
    $welcomeModule = Module::getHighestPriorityModule();

    // If the module name is set, call the welcome route of the module, otherwise return the default welcome view
    return $welcomeModule ?
        App::call(Route::getRoutes()->getByName($welcomeModule.'.welcome')->getController(), ['request' => request()]) :
        view('welcome')->render();
})->name('welcome');

Route::redirect('/login', '/app/login')->name('login');

Route::redirect('/register', '/app/register')->name('register');

Route::redirect('/dashboard', '/app')->name('dashboard');

Route::get('/team-invitations/{invitation}', [TeamInvitationController::class, 'accept'])
    ->middleware(['signed', 'verified', 'auth', AuthenticateSession::class])
    ->name('team-invitations.accept');

// Global footer pages
Route::get('/terms', [App\Http\Controllers\FooterPagesController::class, 'show'])->defaults('page', 'terms')->name('terms');

Route::get('/privacy', [App\Http\Controllers\FooterPagesController::class, 'show'])->defaults('page', 'privacy')->name('privacy');

Route::get('/security', [App\Http\Controllers\FooterPagesController::class, 'show'])->defaults('page', 'security')->name('security');

Route::get('/status', [App\Http\Controllers\FooterPagesController::class, 'show'])->defaults('page', 'status')->name('status');

Route::get('/cookies-settings', [App\Http\Controllers\FooterPagesController::class, 'show'])->defaults('page', 'cookies-settings')->name('cookies-settings');
