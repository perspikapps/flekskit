<?php

use App\Models\User;

// Defining a browser test boots Playwright, so jobs without built assets
// (e.g. the per-part PHP test jobs) must not even declare them.
if (! is_file(dirname(__DIR__, 2).'/public/build/manifest.json')) {
    test('portal browser tests')->skip('Browser tests need the Vite assets: run "npm run build" first.');

    return;
}

/*
| End-to-end checks of the public portal and the /app panel, run through
| Playwright. Named screenshots land in tests/Browser/Screenshots and are
| posted on pull requests by .github/workflows/validate-pr-browser.yml.
*/

it('renders the welcome page', function () {
    visit('/')
        ->assertNoSmoke()
        ->screenshot(filename: 'welcome');
});

it('redirects /login to the portal sign-in form', function () {
    visit('/login')
        ->assertPathIs('/app/login')
        ->assertSee('Sign in')
        ->assertNoSmoke()
        ->screenshot(filename: 'login');
});

it('fits the sign-in form on a phone screen', function () {
    visit('/app/login')
        ->on()->mobile()
        ->assertSee('Sign in')
        ->assertNoSmoke()
        ->screenshot(filename: 'login-mobile');
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create();

    visit('/app/login')
        ->fill('[id="form.email"]', $user->email)
        ->fill('[id="form.password"]', 'wrong-password')
        ->click('button[type="submit"]')
        ->assertSee('These credentials do not match our records')
        ->assertPathIs('/app/login')
        ->screenshot(filename: 'login-invalid');

    $this->assertGuest();
});

it('signs a user in to their team dashboard', function () {
    $user = User::factory()->withPersonalTeam()->create();

    visit('/app/login')
        ->fill('[id="form.email"]', $user->email)
        ->fill('[id="form.password"]', 'password')
        ->click('button[type="submit"]')
        ->assertSee('Dashboard')
        ->assertPathBeginsWith('/app/'.$user->currentTeam->getKey())
        ->assertNoSmoke()
        ->screenshot(filename: 'dashboard');

    $this->assertAuthenticatedAs($user);
});

it('registers a new user and asks them to verify their email', function () {
    visit('/register')
        ->assertPathIs('/app/register')
        ->fill('[id="form.name"]', 'Test User')
        ->fill('[id="form.email"]', 'test@example.com')
        ->fill('[id="form.password"]', 'Password1!')
        ->fill('[id="form.passwordConfirmation"]', 'Password1!')
        ->screenshot(filename: 'register')
        ->click('button[type="submit"]')
        ->assertPathIs('/app/email-verification/prompt')
        ->assertNoSmoke()
        ->screenshot(filename: 'register-verify-email');

    expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
});
