<?php

namespace Modules\Kontext\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Kontext';

    public function map(): void
    {
        $this->mapMcpRoutes();
        $this->mapWebRoutes();
    }

    /**
     * Catalog and OAuth consent screen: session-backed, under /kontext.
     */
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')
            ->prefix('kontext')
            ->name('kontext.')
            ->group(module_path($this->name, '/routes/web.php'));
    }

    /**
     * MCP endpoints, OAuth token/registration endpoints and well-known
     * metadata: stateless and mounted at the root because MCP clients
     * discover them from fixed paths.
     */
    protected function mapMcpRoutes(): void
    {
        Route::middleware('api')
            ->name('kontext.')
            ->group(module_path($this->name, '/routes/mcp.php'));
    }
}
