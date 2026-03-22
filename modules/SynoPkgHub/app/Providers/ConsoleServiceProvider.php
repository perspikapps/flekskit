<?php

namespace Modules\SynoPkgHub\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\SynoPkgHub\Console\Commands\InstallGithubAppCommand;

class ConsoleServiceProvider extends ServiceProvider
{
    /**
     * Register the console commands.
     *
     * @return void
     */
    public function register()
    {
        $this->commands([
            InstallGithubAppCommand::class,
        ]);
    }
}
