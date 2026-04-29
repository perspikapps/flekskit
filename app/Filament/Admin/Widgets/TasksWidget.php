<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TasksWidget extends BaseWidget
{

    public int|string|array $columnSpan = 1;
    protected ?string $pollingInterval = '60s';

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
