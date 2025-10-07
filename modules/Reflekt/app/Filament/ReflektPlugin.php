<?php

namespace Modules\Reflekt\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Reflekt Filament Plugin
 *
 * @package Modules\Reflekt\Filament
 * @description Filament plugin for Reflekt module
 */
class ReflektPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Reflekt';
    }

    public function getId(): string
    {
        return 'reflekt';
    }

    public function boot(Panel $panel): void
    {
        // Plugin boot logic if needed
    }
}
