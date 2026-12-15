<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Pages;

use DateTimeImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Modules\Fiskal\Actions\BuildEstimationInput;
use Modules\Fiskal\Actions\BuildPresenceBreakdown;
use Modules\Fiskal\Actions\EstimatePresenceAllocation;
use Modules\Fiskal\Actions\ExportBreakdownCsv;
use Modules\Fiskal\Actions\ExportEstimationCsv;
use Modules\Fiskal\Filament\Clusters\Fiskal as FiskalCluster;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Support\Breakdown as BreakdownData;
use Modules\Fiskal\Support\Estimation\EstimationResult;
use Modules\Fiskal\Support\FiscalYear;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What the calendar adds up to, four ways: this month, this calendar year, one
 * country's fiscal year, and what the rest of the year is likely to look like.
 */
class Breakdown extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Breakdown';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Breakdown';

    protected static ?string $cluster = FiskalCluster::class;

    protected string $view = 'fiskal::filament.pages.breakdown';

    #[Url(as: 'tab', keep: true)]
    public string $tab = 'month';

    #[Url(as: 'm')]
    public string $month = '';

    #[Url(as: 'y')]
    public int $year = 0;

    #[Url(as: 'c')]
    public ?int $fiscalCountryId = null;

    #[Url(as: 'fy')]
    public ?string $fiscalYearStart = null;

    public function mount(): void
    {
        $today = today()->toDateString();

        $this->month = $this->month !== '' ? $this->month : substr($today, 0, 7);
        $this->year = $this->year > 0 ? $this->year : (int) substr($today, 0, 4);

        $this->fiscalCountryId ??= $this->countries->first()?->id;
        $this->fiscalYearStart ??= $this->currentFiscalYear()?->start;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Country>
     */
    #[Computed]
    public function countries()
    {
        return Country::query()->forUser((int) Auth::id())->get();
    }

    #[Computed]
    public function breakdown(): BreakdownData
    {
        $builder = app(BuildPresenceBreakdown::class);

        return match ($this->tab) {
            'year' => $builder->forCalendarYear((int) Auth::id(), $this->year),
            'fiscal' => $builder->forFiscalYear((int) Auth::id(), $this->selectedFiscalYear()),
            default => $builder->forMonth((int) Auth::id(), $this->month),
        };
    }

    /**
     * Twelve monthly breakdowns, for the stacked bar chart on the year tab.
     *
     * @return array<string, BreakdownData>
     */
    #[Computed]
    public function monthlyBreakdowns(): array
    {
        $builder = app(BuildPresenceBreakdown::class);
        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $key = sprintf('%04d-%02d', $this->year, $month);
            $months[$key] = $builder->forMonth((int) Auth::id(), $key);
        }

        return $months;
    }

    #[Computed]
    public function estimation(): EstimationResult
    {
        EstimatePresenceAllocation::flushMemo();

        return app(EstimatePresenceAllocation::class)
            ->handle(app(BuildEstimationInput::class)->handle((int) Auth::id()));
    }

    /**
     * Every fiscal year of the selected country the user has data for.
     *
     * @return array<string, string>  start date => label
     */
    #[Computed]
    public function fiscalYearOptions(): array
    {
        $country = $this->selectedCountry();

        if ($country === null) {
            return [];
        }

        $options = [];
        $year = $country->currentFiscalYear();

        // Ten years back is plenty: beyond that the days are long filed.
        for ($index = 0; $index < 10; $index++) {
            $options[$year->start] = $year->label();

            $year = FiscalYear::containing(
                (new DateTimeImmutable($year->start))->modify('-1 day')->format('Y-m-d'),
                $country->fiscal_year_start_month,
                $country->fiscal_year_start_day,
            );
        }

        return $options;
    }

    public function selectedCountry(): ?Country
    {
        return $this->countries->firstWhere('id', $this->fiscalCountryId) ?? $this->countries->first();
    }

    public function selectedFiscalYear(): FiscalYear
    {
        $country = $this->selectedCountry();

        if ($country === null) {
            $today = today()->toDateString();

            return FiscalYear::containing($today, 1, 1);
        }

        return $this->fiscalYearStart !== null
            ? $country->fiscalYearContaining($this->fiscalYearStart)
            : $country->currentFiscalYear();
    }

    public function exportBreakdown(): StreamedResponse
    {
        $csv = app(ExportBreakdownCsv::class)->handle($this->breakdown);
        $name = "fiskal-breakdown-{$this->breakdown->start}-{$this->breakdown->end}.csv";

        return response()->streamDownload(fn () => print($csv), $name, ['Content-Type' => 'text/csv']);
    }

    public function exportEstimation(): StreamedResponse
    {
        $input = app(BuildEstimationInput::class)->handle((int) Auth::id());
        $csv = app(ExportEstimationCsv::class)->handle($this->estimation, $input->countries);

        return response()->streamDownload(fn () => print($csv), 'fiskal-estimation.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('managePeriods')
                ->label('Manage fiscal periods')
                ->icon('heroicon-o-lock-closed')
                ->color('gray')
                ->url(FiscalPeriods::getUrl()),

            Action::make('export')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => $this->tab === 'estimation'
                    ? $this->exportEstimation()
                    : $this->exportBreakdown()),
        ];
    }

    private function currentFiscalYear(): ?FiscalYear
    {
        return $this->countries->first()?->currentFiscalYear();
    }
}
