<?php

namespace Modules\SynoPkgHub\Providers;

use Modules\SynoPkgHub\Console\ImportPackageFromFile;
use Modules\SynoPkgHub\Console\ImportPackageFromGithub;
use Modules\AbstractModuleServiceProvider;
use Nwidart\Modules\Traits\PathNamespace;

class SynoPkgHubServiceProvider extends AbstractModuleServiceProvider
{
    use PathNamespace;

    protected string $moduleName = 'SynoPkgHub';

    protected string $moduleNameLower = 'synopkg';

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
        $this->commands([
            ImportPackageFromGithub::class,
        ]);
    }
}
