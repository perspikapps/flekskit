<?php

namespace Modules\SynoPkgHub\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource;
use Perspikapps\FilamentGithubApp\FilamentGithubAppPlugin;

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

    public function boot(Panel $panel): void {}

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
