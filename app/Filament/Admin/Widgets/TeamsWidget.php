<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Team;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeamsWidget extends BaseWidget
{

    public int|string|array $columnSpan = 1;
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $totalTeams = Team::count();
        $teamsWithTasks = Team::whereHas('tasks')->count();

        return [
            Stat::make('Total Teams', $totalTeams)
                ->description('All teams')
                ->color('info'),

            Stat::make('Teams w/ Tasks', $teamsWithTasks)
                ->description('Teams assigned tasks')
                ->color('primary'),
        ];
    }
}
