<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Modules\Fiskal\Actions\BuildPresenceBreakdown;
use Modules\Fiskal\Models\Country;

/**
 * Days per country per month, stacked — the shape of a year at a glance.
 *
 * Each bar is a month and each band a country, drawn in that country's own
 * colour so the chart and the calendar read as the same picture.
 */
class PresenceByMonthChart extends ChartWidget
{
    protected ?string $heading = 'Days per country by month';

    public ?int $year = null;

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $year = $this->year ?? (int) today()->format('Y');
        $countries = Country::query()->forUser((int) Auth::id())->get();
        $builder = app(BuildPresenceBreakdown::class);

        $labels = [];
        $totals = [];

        for ($month = 1; $month <= 12; $month++) {
            $key = sprintf('%04d-%02d', $year, $month);
            $labels[] = \DateTime::createFromFormat('!m', (string) $month)->format('M');
            $breakdown = $builder->forMonth((int) Auth::id(), $key);

            foreach ($countries as $country) {
                $totals[$country->id][] = $breakdown->tallyFor($country->id)?->total() ?? 0;
            }
        }

        return [
            'datasets' => $countries->map(fn (Country $country): array => [
                'label' => $country->name,
                'data' => $totals[$country->id] ?? [],
                'backgroundColor' => $country->color,
                'borderColor' => $country->color,
            ])->values()->all(),
            'labels' => $labels,
        ];
    }

    /**
     * Stacked on both axes: a month has one column, divided between countries.
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'beginAtZero' => true],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ];
    }
}
