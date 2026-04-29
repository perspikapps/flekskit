<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UsersWidget extends BaseWidget
{

    // Keep a compact column span so dashboard shows two columns per row by default
    public int|string|array $columnSpan = 1;
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $totalUsers = User::count();
        $usersWithTasks = User::whereHas('tasks')->count();

        return [
            Stat::make('Total Users', $totalUsers)
                ->description('Registered users')
                ->color('primary'),

            Stat::make('Users w/ Tasks', $usersWithTasks)
                ->description('Users assigned tasks')
                ->color('success'),
        ];
    }
}
