<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UsersTotalWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $totalUsers = User::count();
        $usersWithTasks = User::whereHas('tasks')->count();

        return [
            Stat::make('Total Users', $totalUsers)
                ->description('All registered users')
                ->color('primary'),

            Stat::make('Users with Tasks', $usersWithTasks)
                ->description('Users assigned at least one task')
                ->color('success'),
        ];
    }
}
