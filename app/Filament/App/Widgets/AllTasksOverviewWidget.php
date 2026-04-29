<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\TaskResource;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        // Use the same query logic as TaskResource to count visible tasks (excluding Skedulr tasks)
        $visibleTasksQuery = Task::accessibleToUser($user);

        // Exclude Skedulr tasks by checking if their ID exists in skedulr_tasks table
        if (Schema::hasTable('skedulr_tasks')) {
            $visibleTasksQuery->whereNotExists(
                static function ($subQuery): void {
                    $subQuery->select(DB::raw(1))
                        ->from('skedulr_tasks')
                        ->whereColumn('skedulr_tasks.id', 'tasks.id');
                }
            );
        }

        $totalTasks = $visibleTasksQuery->count();

        // For individual stats, also exclude Skedulr tasks
        $myTasksQuery = Task::where('user_id', $user->id);
        if (Schema::hasTable('skedulr_tasks')) {
            $myTasksQuery->whereNotExists(
                static function ($subQuery): void {
                    $subQuery->select(DB::raw(1))
                        ->from('skedulr_tasks')
                        ->whereColumn('skedulr_tasks.id', 'tasks.id');
                }
            );
        }
        $myTasks = $myTasksQuery->count();

        $teamTasksQuery = Task::whereHas(
            'team',
            static function ($query) use ($user): void {
                $query->whereHas(
                    'users',
                    static function ($query) use ($user): void {
                        $query->where('users.id', $user->id);
                    }
                );
            }
        );
        if (Schema::hasTable('skedulr_tasks')) {
            $teamTasksQuery->whereNotExists(
                static function ($subQuery): void {
                    $subQuery->select(DB::raw(1))
                        ->from('skedulr_tasks')
                        ->whereColumn('skedulr_tasks.id', 'tasks.id');
                }
            );
        }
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
