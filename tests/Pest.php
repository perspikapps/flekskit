<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Pest\Browser\Playwright\Playwright;
use Pest\Browser\ServerManager;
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
    ->group('browser')
    ->beforeEach(function () {
        $this->withVite();
        config(['session.driver' => 'file']);
    })
    ->in('Browser', '../modules/*/tests/Browser', '../packages/*/*/tests/Browser');

// The browser plugin only cleans up after the tests under tests/.
pest()->afterEach(function () {
    ServerManager::instance()->http()->flush();
    Playwright::reset();
})->in('../modules/*/tests/Browser', '../packages/*/*/tests/Browser');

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

/*
|--------------------------------------------------------------------------
| Browser Test Helpers
|--------------------------------------------------------------------------
*/

/**
 * Whether the front end is built. Declaring a browser test starts Playwright,
 * so each browser test file stops here when it is not (e.g. the per-part PHP jobs).
 */
function browserReady(): bool
{
    return is_file(dirname(__DIR__).'/public/build/manifest.json');
}

/**
 * Save an open page as {name}-desktop.png and {name}-phone.png, and check that it
 * is not an error page, has no script error or console output and does not scroll sideways on a phone.
 */
function capture($page, string $name)
{
    // An error page has no script error, so check the HTTP status too.
    $page->assertScript('performance.getEntriesByType("navigation")[0].responseStatus < 400');

    // Lazy widgets load after the page.
    $page->resize(1280, 900)->waitForEvent('networkidle')->screenshot(filename: $name.'-desktop')->assertNoSmoke();

    // The panel's sidebar overlay fades out after the resize and would grey the screenshot.
    $page->resize(390, 844)
        ->assertScript("[...document.querySelectorAll('.fi-sidebar-close-overlay')].every(e => getComputedStyle(e).display === 'none')")
        ->screenshot(filename: $name.'-phone')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');

    return $page->resize(1280, 900);
}
