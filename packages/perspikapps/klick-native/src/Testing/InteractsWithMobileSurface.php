<?php

namespace Perspikapps\KlickNative\Testing;

use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Enums\SurfaceKind;
use Perspikapps\KlickNative\Surface;

/**
 * Boot the application as the mobile surface (routes, device tables),
 * with in-memory fakes for every device capability.
 *
 *     uses(TestCase::class, InteractsWithMobileSurface::class);
 *     beforeEach(fn () => $this->bootMobileSurface());
 *     afterEach(fn () => $this->restoreServerSurface());
 */
trait InteractsWithMobileSurface
{
    /**
     * @param  bool  $withVite  keep real Vite assets (browser tests, after `npm run build`)
     */
    protected function bootMobileSurface(bool $fakeCapabilities = true, bool $withVite = false): CapabilityManager
    {
        Surface::fake(SurfaceKind::Mobile);
        $this->refreshApplication();
        $withVite ? $this->withVite() : $this->withoutVite();
        $this->artisan('migrate', ['--force' => true]);

        $capabilities = $this->app->make(CapabilityManager::class);

        return $fakeCapabilities ? $capabilities->fake() : $capabilities;
    }

    protected function restoreServerSurface(): void
    {
        Surface::restore();
    }
}
