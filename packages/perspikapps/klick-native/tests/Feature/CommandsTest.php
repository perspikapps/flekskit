<?php

use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use Tests\TestCase;

uses(TestCase::class);

it('lists the declared mobile surfaces', function () {
    app(SurfaceRegistry::class)->register(new TestSurface);

    $this->artisan('klick-native:surfaces')
        ->expectsTable(['Surface', 'Module', 'Home', 'Tabs', 'Required', 'Optional'], [
            ['test', '(package)', 'klick-native.diagnostics', 'sync (webview)', 'secure-store', 'location.background'],
        ])
        ->assertSuccessful();
});

it('diagnoses the setup', function () {
    config()->set('klick-native.api.pins', ['only-one']);

    $this->artisan('klick-native:doctor')
        ->expectsOutputToContain('Capability secure_store')
        ->expectsOutputToContain('add a backup pin')
        ->assertSuccessful();
});
