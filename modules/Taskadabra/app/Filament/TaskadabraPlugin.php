<?php

declare(strict_types=1);

namespace Modules\Taskadabra\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class TaskadabraPlugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return 'Taskadabra';
    }

    public function getId(): string
    {
        return 'taskadabra';
    }

    public function boot(Panel $panel): void
    {
        // $panel->registerPage(\Modules\Taskadabra\Filament\Pages\Welcome::class)->path('');
    }
}
