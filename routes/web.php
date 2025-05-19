<?php

use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Arr;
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

    // Get the highest priority module name from cache
    $welcomeModule = cache('welcomeModuleName');

    // If the module name is not in cache, get it from the modules list
    if (! isset($welcomeModule)) {
        $welcomeModule = Arr::first(Module::getOrdered('desc'), function ($value, $key) {
            return Route::getRoutes()->hasNamedRoute(strtolower($key).'.welcome');
        })?->getLowerName();

        cache(['welcomeModuleName' => $welcomeModule], now()->addMinutes(30));
    }

    // If the module name is set, call the welcome route of the module, otherwise return the default welcome view
    return $welcomeModule ?
        App::call(Route::getRoutes()->getByName($welcomeModule.'.welcome')->getController()) :
        view('welcome')->render();

})->name('welcome');

Route::redirect('/login', '/app/login')->name('login');

Route::redirect('/register', '/app/register')->name('register');

Route::redirect('/dashboard', '/app')->name('dashboard');

Route::get('/team-invitations/{invitation}', [TeamInvitationController::class, 'accept'])
    ->middleware(['signed', 'verified', 'auth', AuthenticateSession::class])
    ->name('team-invitations.accept');
