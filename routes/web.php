<?php

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Laravel\Jetstream\Http\Controllers\TeamInvitationController;
use Nwidart\Modules\Facades\Module;
use Perspikapps\KlickNative\Surface;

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

// On a phone (klick-native mobile surface) the app shell is the entry point:
// there is no panel, no web sign-in and no team invitation flow.
if (Surface::isMobile()) {
    Route::redirect('/', '/klick-native')->name('welcome');

    return;
}

// Delegate to the welcome route of the highest-priority module that has one,
// falling back to the default view (e.g. when a cached module was disabled).
Route::get('/', function (Request $request) {
    $welcomeModule = Module::getHighestPriorityModule();
    $welcomeRoute = $welcomeModule ? Route::getRoutes()->getByName($welcomeModule.'.welcome') : null;

    return $welcomeRoute
        ? App::call($welcomeRoute->getController(), ['request' => $request])
        : view('welcome');
})->name('welcome');

Route::redirect('/login', '/app/login')->name('login');

Route::redirect('/register', '/app/register')->name('register');

Route::redirect('/dashboard', '/app')->name('dashboard');

Route::get('/team-invitations/{invitation}', [TeamInvitationController::class, 'accept'])
    ->middleware(['signed', 'verified', 'auth', AuthenticateSession::class])
    ->name('team-invitations.accept');
