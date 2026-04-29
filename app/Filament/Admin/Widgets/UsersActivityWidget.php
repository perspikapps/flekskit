<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UsersActivityWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $activeThisWeek = User::whereHas(
            'tasks',
            static function ($q): void {
                $q->where('created_at', '>=', now()->subDays(7));
            }
        )->count();

        $activeToday = User::whereHas(
            'tasks',
            static function ($q): void {
                $q->where('created_at', '>=', now()->startOfDay());
            }
        )->count();

        return [
            Stat::make('Active This Week', $activeThisWeek)
                ->description('Users assigned tasks this week')
                ->color('secondary'),

            Stat::make('Active Today', $activeToday)
                ->description('Users assigned tasks today')
                ->color('success'),
        ];
    }
}
