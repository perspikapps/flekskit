<?php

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

    protected string $view = 'filament-panels::pages.dashboard';

    public function getWidgets(): array
    {
        return [
            UsersWidget::class,
            TeamsWidget::class,
            TasksWidget::class,
        ];
    }
}
