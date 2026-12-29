<?php

namespace Modules\Skedulr\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class SkedulrPlugin implements Plugin
{
    use ModuleFilamentPlugin {
        register as protected discoverModuleResources;
    }

    public function getModuleName(): string
    {
        return 'Skedulr';
    }

    public function getId(): string
    {
        return 'skedulr';
    }

    /**
     * Tasks belong to a team, and only the "app" panel has a team tenant.
     */
    public function register(Panel $panel): void
    {
        if ($panel->getId() === 'app') {
            $this->discoverModuleResources($panel);
        }
    }

    public function boot(Panel $panel): void {}
}
