<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Widgets;

use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Kontext\Actions\Gateway\GetServerUsageStats;

/**
 * Last-14-days usage of the tenant's MCP servers.
 */
class UsageOverviewWidget extends BaseWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $stats = (new GetServerUsageStats)->handle((int) Filament::getTenant()?->getKey());

        return [
            Stat::make('Requests (14 days)', number_format($stats['total']))
                ->chart(array_values($stats['daily']))
                ->color('primary'),
            Stat::make('Tool calls', number_format($stats['tool_calls']))
                ->description($stats['top_tool'] ? "Top: {$stats['top_tool']}" : 'No calls yet'),
            Stat::make('Error rate', $stats['error_rate'].'%')
                ->color($stats['error_rate'] > 5 ? 'danger' : 'success'),
            Stat::make('p95 latency', $stats['p95_ms'].' ms'),
        ];
    }
}
