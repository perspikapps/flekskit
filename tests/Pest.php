<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| In-Memory Test Environment
|--------------------------------------------------------------------------
|
| Stale bootstrap/cache/*.php files (config, routes, package manifests, ...)
| are baked against whatever environment last ran "composer install" or
| "artisan optimize" — almost never the sqlite in-memory "testing" env
| phpunit.xml defines. Booting the app against that mismatched cache
| produces confusing, order-dependent failures. Wipe it once per test
| run so every entry point (pest, artisan test, sail artisan test, CI)
| always boots from source.
|
*/

if ((getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? null)) === 'testing') {
    foreach (glob(__DIR__.'/../bootstrap/cache/*.php') ?: [] as $cached) {
        @unlink($cached);
    }
}

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

// Browser tests drive the real UI through Playwright: they need the built Vite
// assets, and a session that outlives a request (phpunit.xml uses "array").
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        if (! is_file(public_path('build/manifest.json'))) {
            $this->markTestSkipped('Browser tests need the Vite assets: run "npm run build" first.');
        }

        $this->withVite();
        config(['session.driver' => 'file']);
    })
    ->in('Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});
