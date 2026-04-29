<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TasksOverviewWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $totalTasks = Task::count();
        $unassignedTasks = Task::whereNull('user_id')->count();

        return [
            Stat::make('Total Tasks', $totalTasks)
                ->description('All tasks in system')
                ->color('primary'),

            Stat::make('Unassigned Tasks', $unassignedTasks)
                ->description('Tasks without assignee')
                ->color('warning'),
        ];
    }
}
