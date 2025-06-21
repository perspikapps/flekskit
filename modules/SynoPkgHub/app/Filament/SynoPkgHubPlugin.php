<?php

namespace Modules\SynoPkgHub\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class SynoPkgHubPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'SynoPkgHub';
    }

    public function getId(): string
    {
        return 'synopkghub';
    }

    public function boot(Panel $panel): void
    {
        $panel->discoverClusters(app_path('Filament/Clusters'), for: 'Modules\\SynoPkgHub\\Filament\\Clusters');
    }
}
