<?php

namespace Modules\Monkey\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Monkey Filament Plugin
 *
 * @package Modules\Monkey\Filament
 * @description Filament plugin for Monkey token banking module
 */
class MonkeyPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Monkey';
    }

    public function getId(): string
    {
        return 'monkey';
    }

    public function boot(Panel $panel): void
    {
        // Plugin boot logic if needed
    }
}
