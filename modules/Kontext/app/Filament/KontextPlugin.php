<?php

namespace Modules\Kontext\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Kontext\Filament\Admin\Resources\AllServersResource;
use Modules\Kontext\Filament\Admin\Resources\DeploymentResource;
use Modules\Kontext\Filament\Admin\Resources\OAuthClientResource;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;

/**
 * Registers Kontext in Filament: the tenant-scoped Kontext cluster on the
 * `app` panel, and platform-operator resources on the `admin` panel.
 */
class KontextPlugin implements Plugin
{
    use ModuleFilamentPlugin {
        register as protected discoverModuleResources;
    }

    public function getModuleName(): string
    {
        return 'Kontext';
    }

    public function getId(): string
    {
        return 'kontext';
    }

    public function boot(Panel $panel): void {}

    public function register(Panel $panel): void
    {
        // Cluster discovery only on the tenant panel: the admin panel has no
        // tenant, so tenant-scoped resources would register broken routes.
        if ($panel->getId() === 'app') {
            $this->discoverModuleResources($panel);

            return;
        }

        if ($panel->getId() === 'admin') {
            $panel->resources([
                RuntimeHostResource::class,
                AllServersResource::class,
                DeploymentResource::class,
                OAuthClientResource::class,
            ]);
        }
    }
}
