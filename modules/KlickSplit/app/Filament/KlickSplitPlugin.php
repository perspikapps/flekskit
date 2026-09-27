<?php

namespace Modules\KlickSplit\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class KlickSplitPlugin implements Plugin
{
    use ModuleFilamentPlugin {
        register as protected discoverModuleResources;
    }

    public function getModuleName(): string
    {
        return 'KlickSplit';
    }

    public function getId(): string
    {
        return 'klicksplit';
    }

    public function boot(Panel $panel): void {}

    /**
     * Monorepos belong to a team: only discover the cluster on the tenant
     * "app" panel, never on the tenant-less admin panel.
     */
    public function register(Panel $panel): void
    {
        if ($panel->getId() === 'app') {
            $this->discoverModuleResources($panel);
        }
    }
}
