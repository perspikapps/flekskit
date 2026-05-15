<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Nwidart\Modules\FileRepository;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        // Clear the FileRepository static module cache before the app is flushed.
        // Without this, stale Module instances (holding a reference to the previous
        // test's flushed container) are returned in subsequent tests, causing
        // "Call to undefined method Config::get()" failures.
        if ($this->app && $this->app->bound('modules')) {
            $this->app->make('modules')->resetModules();
        }

        parent::tearDown();
    }
}
