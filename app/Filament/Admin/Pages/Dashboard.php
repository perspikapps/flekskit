<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Admin Dashboard
 *
 * @description Main dashboard for administrators showing task statistics
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static string $view = 'filament-panels::pages.dashboard';

    public function getWidgets(): array
    {
        return [
            \App\Filament\Admin\Widgets\UsersWidget::class,
            \App\Filament\Admin\Widgets\TeamsWidget::class,
            \App\Filament\Admin\Widgets\TasksWidget::class,
        ];
    }
}
