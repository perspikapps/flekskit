<?php

use App\Models\User;

if (! browserReady()) {
    return;
}

it('shows the home page', function () {
    capture(visit('/'), 'core-home');
});

it('shows the forms of a signed-out visitor', function (string $url, string $path, string $name) {
    capture(visit($url)->assertPathIs($path), $name);
})->with([
    'log in' => ['/login', '/app/login', 'core-login'],
    'register' => ['/register', '/app/register', 'core-register'],
    'forgotten password' => ['/app/password-reset/request', '/app/password-reset/request', 'core-password-reset'],
]);

it('rejects invalid credentials', function () {
    $user = User::factory()->create();

    $page = visit('/app/login')
        ->fill('[id="form.email"]', $user->email)
        ->fill('[id="form.password"]', 'wrong-password')
        ->click('button[type="submit"]')
        ->assertSee('These credentials do not match our records')
        ->assertPathIs('/app/login');

    capture($page, 'core-login-invalid');

    $this->assertGuest();
});

it('signs a user in to their team dashboard', function () {
    $user = User::factory()->withPersonalTeam()->create(['name' => 'Ada Martin']);

    $page = visit('/app/login')
        ->fill('[id="form.email"]', $user->email)
        ->fill('[id="form.password"]', 'password')
        ->click('button[type="submit"]')
        ->assertSee('Dashboard')
        ->assertPathBeginsWith('/app/'.$user->currentTeam->getKey());

    capture($page, 'core-dashboard');

    $this->assertAuthenticatedAs($user);
});

it('registers a new user and asks them to verify their email', function () {
    $page = visit('/app/register')
        ->fill('[id="form.name"]', 'Test User')
        ->fill('[id="form.email"]', 'test@example.com')
        ->fill('[id="form.password"]', 'Password1!')
        ->fill('[id="form.passwordConfirmation"]', 'Password1!')
        ->click('button[type="submit"]')
        ->assertPathIs('/app/email-verification/prompt');

    capture($page, 'core-verify-email');

    expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
});
