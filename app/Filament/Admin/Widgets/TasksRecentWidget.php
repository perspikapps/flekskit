<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TasksRecentWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $createdThisWeek = Task::where('created_at', '>=', now()->subDays(7))->count();
        $createdToday = Task::where('created_at', '>=', now()->startOfDay())->count();

        return [
            Stat::make('Created This Week', $createdThisWeek)
                ->description('Tasks created in last 7 days')
                ->color('purple'),

            Stat::make('Created Today', $createdToday)
                ->description('Tasks created today')
                ->color('secondary'),
        ];
    }
}
