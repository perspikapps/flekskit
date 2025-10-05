<?php

namespace Modules\Adikt\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class Adikt implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Adikt';
    }

    public function getId(): string
    {
        return 'adikt';
    }

    public function boot(Panel $panel): void
    {
        // TODO: Implement boot() method.
    }
}
