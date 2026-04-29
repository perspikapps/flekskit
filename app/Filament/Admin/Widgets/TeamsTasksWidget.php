<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Team;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeamsTasksWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $teamsWithRecentTasks = Team::whereHas(
            'tasks',
            static function ($q): void {
                $q->where('created_at', '>=', now()->subDays(7));
            }
        )->count();

        $teamsWithActiveTasks = Team::whereHas('tasks')->count();

        return [
            Stat::make('Teams w/ Recent Tasks', $teamsWithRecentTasks)
                ->description('Teams with tasks in last 7 days')
                ->color('info'),

            Stat::make('Teams w/ Any Tasks', $teamsWithActiveTasks)
                ->description('Teams with tasks')
                ->color('primary'),
        ];
    }
}
