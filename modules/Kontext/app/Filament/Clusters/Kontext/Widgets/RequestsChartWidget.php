<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Widgets;

use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;
use Modules\Kontext\Actions\Gateway\GetServerUsageStats;

/**
 * Daily request volume over the last 14 days, for the tenant or one server.
 */
class RequestsChartWidget extends ChartWidget
{
    public ?int $serverId = null;

    protected ?string $heading = 'Requests per day';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '220px';

    protected function getData(): array
    {
        $daily = (new GetServerUsageStats)->handle((int) Filament::getTenant()?->getKey(), $this->serverId)['daily'];

        return [
            'datasets' => [[
                'label' => 'Requests',
                'data' => array_values($daily),
                'fill' => true,
            ]],
            'labels' => array_map(fn (string $day) => Carbon::parse($day)->format('M j'), array_keys($daily)),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
