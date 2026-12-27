<?php

use App\Filament\Pages\Portal;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\App;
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

// Delegate to the welcome route of the highest-priority module that has one,
// falling back to the default view when no enabled module has one.
Route::get('/', function (Request $request) {
    $welcomeModule = Module::getHighestPriorityModule();
    $welcomeRoute = $welcomeModule ? Route::getRoutes()->getByName($welcomeModule.'.welcome') : null;

    return $welcomeRoute
        ? App::call($welcomeRoute->getController(), ['request' => $request])
        : view('welcome');
})->name('welcome');

// Not /modules: public/modules is the asset directory of laravel-modules.
Route::get('/portal', Portal::class)->name('portal');

Route::redirect('/login', '/app/login')->name('login');

Route::redirect('/register', '/app/register')->name('register');

Route::redirect('/dashboard', '/app')->name('dashboard');

Route::get('/team-invitations/{invitation}', [TeamInvitationController::class, 'accept'])
    ->middleware(['signed', 'verified', 'auth', AuthenticateSession::class])
    ->name('team-invitations.accept');
