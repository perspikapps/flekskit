<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Pages;

use DateTimeImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Modules\Fiskal\Actions\BuildEstimationInput;
use Modules\Fiskal\Actions\BuildMonthCalendar;
use Modules\Fiskal\Actions\CycleDayCountry;
use Modules\Fiskal\Actions\EstimatePresenceAllocation;
use Modules\Fiskal\Actions\ToggleDayLock;
use Modules\Fiskal\Actions\ToggleDayTransport;
use Modules\Fiskal\Filament\Clusters\Fiskal as FiskalCluster;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\ClosedPeriods;
use Modules\Fiskal\Support\DayCell;
use RuntimeException;

/**
 * The month grid: one tap per day, and the year takes care of itself.
 *
 * Every gesture is routed through an Action, so the rules that decide what a
 * tap means live in one place and the page only has to decide what to say when
 * the answer is no.
 */
class Calendar extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Calendar';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Calendar';

    protected static ?string $cluster = FiskalCluster::class;

    protected string $view = 'fiskal::filament.pages.calendar';

    /**
     * Kept in the URL so the back button and a reload land on the month you
     * were actually looking at.
     */
    #[Url(as: 'm', keep: true)]
    public string $month = '';

    #[Url(as: 'view')]
    public string $mode = 'month';

    public bool $pickerOpen = false;

    public function mount(): void
    {
        if (! $this->isValidMonth($this->month)) {
            $this->month = $this->today()->format('Y-m');
        }
    }

    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->modify('first day of previous month')->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->modify('first day of next month')->format('Y-m');
    }

    public function goToToday(): void
    {
        $this->month = $this->today()->format('Y-m');
        $this->mode = 'month';
    }

    public function openMonth(string $month): void
    {
        if ($this->isValidMonth($month)) {
            $this->month = $month;
            $this->mode = 'month';
            $this->pickerOpen = false;
        }
    }

    public function togglePicker(): void
    {
        $this->pickerOpen = ! $this->pickerOpen;
    }

    public function toggleYearView(): void
    {
        $this->mode = $this->mode === 'year' ? 'month' : 'year';
    }

    public function shiftYear(int $offset): void
    {
        $this->month = $this->monthStart()
            ->modify(($offset >= 0 ? '+' : '-').abs($offset).' year')
            ->format('Y-m');
    }

    /**
     * A tap cycles the country. Refusals come back as toasts, never as silence.
     *
     * Not named tap(): Livewire\Component already has one, from Laravel's
     * Tappable trait, and redeclaring it is a fatal signature clash.
     */
    public function cycleDay(string $date): void
    {
        $this->attempt(fn () => app(CycleDayCountry::class)->handle($this->userId(), $date));
    }

    /**
     * A long press means transport on a Grey day and lock on a coloured one —
     * the two things you can say about a day whose country is, or is not, known.
     */
    public function longPress(string $date): void
    {
        $entry = DayEntry::query()
            ->forUser($this->userId())
            ->where('date', $date)
            ->first();

        $this->attempt(fn () => $entry?->country_id === null
            ? app(ToggleDayTransport::class)->handle($this->userId(), $date)
            : app(ToggleDayLock::class)->handle($this->userId(), $date));
    }

    /**
     * @return array<int, DayCell>
     */
    #[Computed]
    public function cells(): array
    {
        return app(BuildMonthCalendar::class)->handle($this->userId(), $this->month);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Country>
     */
    #[Computed]
    public function countries()
    {
        return Country::query()->forUser($this->userId())->get();
    }

    /**
     * Headroom for every capped country, recomputed after each edit so the
     * strip never shows a number the calendar has already contradicted.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function headroom(): array
    {
        EstimatePresenceAllocation::flushMemo();

        $input = app(BuildEstimationInput::class)->handle($this->userId());

        return app(EstimatePresenceAllocation::class)->handle($input)->headroomByCountry();
    }

    /**
     * The twelve mini grids of the year overview.
     *
     * @return array<string, array<int, DayCell>>
     */
    #[Computed]
    public function year(): array
    {
        $year = $this->monthStart()->format('Y');
        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $key = sprintf('%s-%02d', $year, $month);
            $months[$key] = app(BuildMonthCalendar::class)->handle($this->userId(), $key);
        }

        return $months;
    }

    /**
     * Months of the displayed year that hold at least one entry, so the picker
     * can dot them.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function monthsWithEntries(): array
    {
        $year = $this->monthStart()->format('Y');

        return DayEntry::query()
            ->forUser($this->userId())
            ->betweenDates("{$year}-01-01", "{$year}-12-31")
            ->pluck('date')
            ->map(fn (string $date): string => substr($date, 0, 7))
            ->unique()
            ->values()
            ->all();
    }

    #[Computed]
    public function closedPeriods(): ClosedPeriods
    {
        return ClosedPeriods::forUser($this->userId());
    }

    #[Computed]
    public function headingLabel(): string
    {
        return $this->monthStart()->format('F Y');
    }

    #[Computed]
    public function yearLabel(): string
    {
        return $this->monthStart()->format('Y');
    }

    /**
     * Run a gesture, and turn a domain refusal into the toast the spec asks for.
     */
    private function attempt(callable $gesture): void
    {
        try {
            $gesture();
        } catch (RuntimeException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            // The optimistic edit in the browser has to be rolled back.
            $this->dispatch('fiskal-edit-refused');
        }
    }

    private function userId(): int
    {
        return (int) Auth::id();
    }

    private function monthStart(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->month.'-01');
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable(today()->toDateString());
    }

    private function isValidMonth(?string $month): bool
    {
        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;
    }

    /**
     * Yesterday and tomorrow, for the month strip's swipe targets.
     */
    #[Computed]
    public function adjacentMonths(): array
    {
        $start = $this->monthStart();

        return [
            'previous' => $start->modify('first day of previous month')->format('Y-m'),
            'next' => $start->modify('first day of next month')->format('Y-m'),
        ];
    }
}
