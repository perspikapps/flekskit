<?php

/*
| Regression net for the surface-aware bootstrap: the existing panels still
| render without JavaScript errors or console noise.
*/

it('renders the panel sign-in pages without errors', function () {
    visit(['/app/login', '/admin/login'])->assertNoSmoke();
});

it('renders the app sign-in page on a phone', function () {
    visit('/app/login')->on()->mobile()->assertNoSmoke()->assertSee('Sign in');
});
