<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\TaskResource;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Admin Tasks Overview Widget
 *
 * @description Widget displaying comprehensive task statistics for administrators
 */
class AllTasksOverviewWidget extends BaseWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $totalTasks = Task::count();

        // Assignment breakdown
        $assignedTasks = Task::whereNotNull('user_id')->count();
        $unassignedTasks = Task::whereNull('user_id')->count();

        // Team breakdown
        $teamTasks = Task::whereNotNull('team_id')->count();
        $individualTasks = Task::whereNull('team_id')->count();

        // Recent activity
        $recentTasks = Task::where('created_at', '>=', now()->subDays(7))->count();
        $todayTasks = Task::where('created_at', '>=', now()->startOfDay())->count();

        return [
            Stat::make('Total Tasks', $totalTasks)
                ->description('All tasks in the system')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('primary')
                ->url(TaskResource::getUrl('index')),

            Stat::make('Assigned Tasks', $assignedTasks)
                ->description('Tasks with assigned users')
                ->descriptionIcon('heroicon-m-user')
                ->color('success')
                ->url(TaskResource::getUrl('index', ['tableFilters[user_id][isBlank]' => false])),

            Stat::make('Unassigned Tasks', $unassignedTasks)
                ->description('Tasks without assignee')
                ->descriptionIcon('heroicon-m-user-minus')
                ->color('warning')
                ->url(TaskResource::getUrl('index', ['tableFilters[user_id][isBlank]' => true])),

            Stat::make('Team Tasks', $teamTasks)
                ->description('Tasks assigned to teams')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info')
                ->url(TaskResource::getUrl('index', ['tableFilters[team_id][isBlank]' => false])),

            Stat::make('Individual Tasks', $individualTasks)
                ->description('Tasks without team assignment')
                ->descriptionIcon('heroicon-m-user')
                ->color('gray')
                ->url(TaskResource::getUrl('index', ['tableFilters[team_id][isBlank]' => true])),

            Stat::make('This Week', $recentTasks)
                ->description('Tasks created in the last 7 days')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('purple')
                ->url(TaskResource::getUrl('index')),
        ];
    }
}
