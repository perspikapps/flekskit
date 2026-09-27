<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\TaskResource;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * All Tasks Overview Widget
 *
 * @description Widget displaying comprehensive task statistics with clickable badges
 */
class AllTasksOverviewWidget extends BaseWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        // Same scoping as TaskResource: base tasks visible to the user
        $visibleTasksQuery = Task::base()->accessibleToUser($user);

        $totalTasks = $visibleTasksQuery->count();

        $myTasksQuery = Task::base()->where('user_id', $user->id);
        $myTasks = $myTasksQuery->count();

        $teamTasksQuery = Task::base()->whereHas(
            'team', function ($query) use ($user) {
                $query->whereHas(
                    'users', function ($query) use ($user) {
                        $query->where('users.id', $user->id);
                    }
                );
            }
        );
        $teamTasks = $teamTasksQuery->count();

        $unassignedTasksQuery = $visibleTasksQuery->whereNull('user_id');
        $unassignedTasks = $unassignedTasksQuery->count();

        return [
            Stat::make('Total Visible Tasks', $totalTasks)
                ->description('All tasks you can access')
                ->descriptionIcon('heroicon-m-eye')
                ->color('primary')
                ->url(TaskResource::getUrl('index')),

            Stat::make('My Tasks', $myTasks)
                ->description('Tasks assigned directly to you')
                ->descriptionIcon('heroicon-m-user')
                ->color('success')
                ->url(TaskResource::getUrl('index', ['tableFilters' => ['my_tasks' => ['isActive' => true]]])),

            Stat::make('Team Tasks', $teamTasks)
                ->description('Tasks from your teams')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info')
                ->url(TaskResource::getUrl('index', ['tableFilters' => ['current_team_only' => ['isActive' => false]]])),

            Stat::make('Unassigned', $unassignedTasks)
                ->description('Tasks without assignee')
                ->descriptionIcon('heroicon-m-question-mark-circle')
                ->color('warning')
                ->url(TaskResource::getUrl('index', ['tableFilters' => ['user_id' => ['value' => null]]])),
        ];
    }
}
