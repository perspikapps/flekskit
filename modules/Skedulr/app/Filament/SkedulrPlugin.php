<?php

namespace Modules\Skedulr\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Skedulr Filament Plugin
 *
 * @description Filament plugin for the Skedulr task management module
 */
class SkedulrPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Skedulr';
    }

    public function getId(): string
    {
        return 'skedulr';
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
