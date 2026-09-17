<?php

namespace Modules\Fiskal\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Registers the Fiskal cluster on the tenant panel.
 *
 * Fiskal is personal data — one user's own days — so it belongs on the app
 * panel only; the admin panel has nothing to show for it.
 */
class FiskalPlugin implements Plugin
{
    use ModuleFilamentPlugin {
        register as protected discoverModuleResources;
    }

    public function getModuleName(): string
    {
        return 'Fiskal';
    }

    public function getId(): string
    {
        return 'fiskal';
    }

    public function register(Panel $panel): void
    {
        if ($panel->getId() !== 'app') {
            return;
        }

        $this->discoverModuleResources($panel);
    }

    public function boot(Panel $panel): void {}
}
