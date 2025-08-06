<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TasksWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '60s';

    public int|string|array $columnSpan = 1;

    protected function getStats(): array
    {
        $totalTasks = Task::count();
        $unassignedTasks = Task::whereNull('user_id')->count();

        return [
            Stat::make('Total Tasks', $totalTasks)
                ->description('All tasks')
                ->color('primary'),

            Stat::make('Unassigned', $unassignedTasks)
                ->description('No assignee')
                ->color('warning'),
        ];
    }
}
