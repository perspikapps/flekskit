<?php

namespace Modules\Kontext\Providers;

use App\Models\Team;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Modules\Kontext\Actions\Gateway\PruneRequestLogs;
use Modules\Kontext\Actions\Runtime\ReconcileDeployments;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Observers\SyncRuntimeHostWithFlyAccount;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Kontext: MCP hosting platform.
 *
 * Serves hosted MCP servers at /mcp/{slug} (built-in gateway or proxied
 * containers), an OAuth 2.1 authorization server for MCP clients, a public
 * catalog under /kontext and the Filament management UI.
 */
class KontextServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    protected string $moduleName = 'Kontext';

    protected string $moduleNameLower = 'kontext';

    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile()
            ->hasViews($this->moduleNameLower)
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app');
    }

    public function bootingPackage(): void
    {
        $ns = Config::get('modules.namespace');
        Blade::componentNamespace($ns.'\\'.$this->moduleName.'\\View\\Components', $this->moduleNameLower);
    }

    public function packageBooted(): void
    {
        Team::resolveRelationUsing('mcpServers', function (Team $team) {
            return $team->hasMany(McpServer::class);
        });

        FlyAccount::observe(SyncRuntimeHostWithFlyAccount::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->call(fn () => (new ReconcileDeployments)->handle())
                ->name('kontext:reconcile-deployments')
                ->everyMinute()
                ->withoutOverlapping();

            $schedule->call(fn () => (new PruneRequestLogs)->handle())
                ->name('kontext:prune-request-logs')
                ->daily();
        });
    }

    public function packageRegistered(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
    }
}
