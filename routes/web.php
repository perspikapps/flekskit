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
Route::get('/terms', function () {
    return '<h1>Terms and Conditions</h1><p>This is a test page for terms and conditions.</p>';
})->name('terms');

Route::get('/privacy', function () {
    $page = new \stdClass();
    $page->title = 'Privacy Policy';
    $page->content = file_get_contents(base_path('modules/SynoPkgHub/resources/pages/privacy.md'));
    
    // Extract content after frontmatter
    $content = preg_replace('/^---.*?---\s*/s', '', $page->content);
    $page->content = $content;
    
    return view('vendor.klick-pages._markdown', ['page' => $page]);
})->name('privacy');

Route::get('/security', function () {
    $page = new \stdClass();
    $page->title = 'Security Policy';
    $page->content = file_get_contents(base_path('modules/SynoPkgHub/resources/pages/security.md'));
    
    // Extract content after frontmatter
    $content = preg_replace('/^---.*?---\s*/s', '', $page->content);
    $page->content = $content;
    
    return view('vendor.klick-pages._markdown', ['page' => $page]);
})->name('security');

Route::get('/status', function () {
    $page = new \stdClass();
    $page->title = 'Service Status';
    $page->content = file_get_contents(base_path('modules/SynoPkgHub/resources/pages/status.md'));
    
    // Extract content after frontmatter
    $content = preg_replace('/^---.*?---\s*/s', '', $page->content);
    $page->content = $content;
    
    return view('vendor.klick-pages._markdown', ['page' => $page]);
})->name('status');

Route::get('/cookies-settings', function () {
    $page = new \stdClass();
    $page->title = 'Cookie Settings';
    $page->content = file_get_contents(base_path('modules/SynoPkgHub/resources/pages/cookies-settings.md'));
    
    // Extract content after frontmatter
    $content = preg_replace('/^---.*?---\s*/s', '', $page->content);
    $page->content = $content;
    
    return view('vendor.klick-pages._markdown', ['page' => $page]);
})->name('cookies-settings');
