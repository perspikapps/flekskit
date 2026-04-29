<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\TasksWidget;
use App\Filament\Admin\Widgets\TeamsWidget;
use App\Filament\Admin\Widgets\UsersWidget;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Admin Dashboard
 *
 * @description Main dashboard for administrators showing task statistics
 */
class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';

    public function getWidgets(): array
    {
        return [
            UsersWidget::class,
            TeamsWidget::class,
            TasksWidget::class,
        ];
    }
}
