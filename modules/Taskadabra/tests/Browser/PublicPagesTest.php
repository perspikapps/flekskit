<?php

if (! browserReady()) {
    return;
}

it('shows the public home', function () {
    // The browser plugin only starts for a visit() that follows a space or a new line.
    capture(
        visit('/taskadabra')->assertSee('Taskadabra!')->assertSee('Sign up free'),
        'taskadabra-home'
    );
});

it('leads from the home to the login form', function () {
    capture(
        visit('/taskadabra')->click('Log in')->assertPathIs('/app/login')->assertSee('Sign in'),
        'taskadabra-login'
    );
});

it('leads from the home to the registration form', function () {
    capture(
        visit('/taskadabra')->click('Sign up with your email address.')->assertPathIs('/app/register')->assertSee('Sign up'),
        'taskadabra-register'
    );
});
