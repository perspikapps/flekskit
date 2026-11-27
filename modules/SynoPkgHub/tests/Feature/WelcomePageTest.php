<?php

use Tests\TestCase;

uses(TestCase::class);

it('renders the public welcome page with login and register links', function () {
    $this->withoutVite()
        ->get('/')
        ->assertOk()
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false)
        ->assertSee('Create Your Account');
});
