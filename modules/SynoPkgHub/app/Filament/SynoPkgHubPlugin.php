<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;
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

    public function boot(Panel $panel): void
    {
    }

    public function afterRegister(Panel $panel): void
    {
        $panel
            ->plugins([
                FilamentGithubAppPlugin::make(),
            ]);
    }
}
