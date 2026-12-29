<?php

namespace Modules\Skedulr\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;

/**
 * Task Statistics Widget
 *
 * @description Widget displaying task statistics with clickable badges
 */
class TaskStatsWidget extends BaseWidget
{
    // Shown on the task list only, not on the panel's dashboard
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = '30s';

    // Two per row on a phone, so the task list stays close to the top
    protected int|array|null $columns = ['default' => 2, 'md' => 3];

    protected function getStats(): array
    {
        $totalTasks = TaskResource::getEloquentQuery()->count();
        $completedTasks = TaskResource::getEloquentQuery()->where('status', Task::STATUS_COMPLETED)->count();
        $overdueTasks = TaskResource::getEloquentQuery()->where('end_date', '<', now())
            ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED])
            ->count();
        $inProgressTasks = TaskResource::getEloquentQuery()->where('status', Task::STATUS_IN_PROGRESS)->count();
        $pendingTasks = TaskResource::getEloquentQuery()->where('status', Task::STATUS_PENDING)->count();
        $highPriorityTasks = TaskResource::getEloquentQuery()->whereIn('priority', [Task::PRIORITY_HIGH, Task::PRIORITY_URGENT])
            ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED])
            ->count();

        return [
            Stat::make('Total Tasks', $totalTasks)
                ->description('All tasks of the team')
                ->descriptionIcon('heroicon-m-list-bullet')
                ->color('primary')
                ->url(TaskResource::getUrl('index')),

            Stat::make('Completed', $completedTasks)
                ->description('Successfully completed tasks')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->url(TaskResource::getUrl('index', ['filters' => ['status' => ['values' => [Task::STATUS_COMPLETED]]]])),

            Stat::make('In Progress', $inProgressTasks)
                ->description('Currently active tasks')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->url(TaskResource::getUrl('index', ['filters' => ['status' => ['values' => [Task::STATUS_IN_PROGRESS]]]])),

            Stat::make('Pending', $pendingTasks)
                ->description('Tasks waiting to start')
                ->descriptionIcon('heroicon-m-pause-circle')
                ->color('gray')
                ->url(TaskResource::getUrl('index', ['filters' => ['status' => ['values' => [Task::STATUS_PENDING]]]])),

            Stat::make('Overdue', $overdueTasks)
                ->description('Tasks past their due date')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger')
                ->url(TaskResource::getUrl('index', ['filters' => ['overdue_status' => ['value' => 'overdue']]])),

            Stat::make('High Priority', $highPriorityTasks)
                ->description('High and urgent priority tasks')
                ->descriptionIcon('heroicon-m-flag')
                ->color('warning')
                ->url(TaskResource::getUrl('index', ['filters' => ['priority' => ['values' => [Task::PRIORITY_HIGH, Task::PRIORITY_URGENT]]]])),
        ];
    }
}
