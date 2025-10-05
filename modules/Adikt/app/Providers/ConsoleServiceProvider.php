<?php

namespace Modules\Adikt\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Adikt\Console\Commands\ArchiveExpiredAdsCommand;

/**
 * Console Service Provider
 *
 * @package Modules\Adikt\Providers
 * @description Registers console commands for the module
 */
class ConsoleServiceProvider extends ServiceProvider
{
    /**
     * The commands to register.
     *
     * @var array
     */
    protected $commands = [
        ArchiveExpiredAdsCommand::class,
    ];

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->commands($this->commands);
    }
}
