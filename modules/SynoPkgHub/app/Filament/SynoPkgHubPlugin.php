<?php

namespace Modules\SynoPkgHub\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource;
use Perspikapps\FilamentGithubApp\FilamentGithubAppPlugin;

class SynoPkgHubPlugin implements Plugin
{
    use ModuleFilamentPlugin {
        register as protected discoverModuleResources;
    }

    public function getModuleName(): string
    {
        return 'SynoPkgHub';
    }

    public function getId(): string
    {
        return 'synopkghub';
    }

    public function boot(Panel $panel): void {}

    /**
     * The SynoPkgHub cluster and its tenant-scoped resources/pages/widgets
     * only make sense under a team tenant. The trait's register() discovers
     * the Filament/Clusters directory unconditionally - Filament then
     * auto-discovers everything nested under Clusters/SynoPkgHub/{Resources,
     * Pages,Widgets} as part of that cluster, on whichever panel calls it.
     * Without this override that also registers the whole tenant UI on the
     * admin panel (which has no tenant), producing a broken
     * ./admin/syno-pkg-hub cluster route. Only run full discovery on the
     * tenant "app" panel; admin still gets afterRegister()'s
     * CatalogGrantResource/FilamentGithubAppPlugin registration.
     */
    public function register(Panel $panel): void
    {
        if ($panel->getId() === 'app') {
            $this->discoverModuleResources($panel);

            return;
        }

        $this->afterRegister($panel);
    }

    public function afterRegister(Panel $panel)
    {
        $panel
            ->plugins([
                FilamentGithubAppPlugin::make(),
            ]);

        if ($panel->getId() === 'admin') {
            $panel->resources([
                CatalogGrantResource::class,
            ]);
        }
    }
}
