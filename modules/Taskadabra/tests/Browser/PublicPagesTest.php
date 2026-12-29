<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Declaring a browser test starts Playwright, so declare none until "npm run build" has run.
if (! is_file(dirname(__DIR__, 4).'/public/build/manifest.json')) {
    return;
}

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withVite();
    // phpunit.xml's "array" driver loses the session between requests.
    config(['session.driver' => 'file']);
});

dataset('screens', [
    'desktop' => ['desktop', 1280, 900],
    'phone' => ['phone', 390, 844],
]);

it('shows the public home', function (string $screen, int $width, int $height) {
    visit('/taskadabra')
        ->resize($width, $height)
        ->assertSee('Taskadabra!')
        ->assertSee('Sign up free')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "taskadabra-home-{$screen}");
})->with('screens');

it('leads from the home to the login form', function (string $screen, int $width, int $height) {
    visit('/taskadabra')
        ->resize($width, $height)
        ->click('Log in')
        ->assertPathIs('/app/login')
        ->assertSee('Sign in')
        ->assertNoSmoke()
        ->screenshot(filename: "taskadabra-login-{$screen}");
})->with('screens');

it('leads from the home to the registration form', function (string $screen, int $width, int $height) {
    visit('/taskadabra')
        ->resize($width, $height)
        ->click('Sign up with your email address.')
        ->assertPathIs('/app/register')
        ->assertSee('Sign up')
        ->assertNoSmoke()
        ->screenshot(filename: "taskadabra-register-{$screen}");
})->with('screens');
