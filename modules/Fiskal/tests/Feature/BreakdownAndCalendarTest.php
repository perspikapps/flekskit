<?php

namespace Modules\Fiskal\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Fiskal\Actions\BuildEstimationInput;
use Modules\Fiskal\Actions\BuildMonthCalendar;
use Modules\Fiskal\Actions\BuildPresenceBreakdown;
use Modules\Fiskal\Actions\CloseFiscalPeriod;
use Modules\Fiskal\Actions\ExportBreakdownCsv;
use Modules\Fiskal\Actions\ReorderCountries;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\DayCell;
use Modules\Fiskal\Support\FiscalYear;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-06-15');

    $this->user = User::factory()->create();

    $this->france = Country::factory()->for($this->user)->create([
        'name' => 'France',
        'iso_code' => 'FR',
        'color' => '#2563EB',
        'sort_order' => 0,
        'max_days_per_fiscal_year' => 183,
    ]);

    $this->uk = Country::factory()->for($this->user)->create([
        'name' => 'United Kingdom',
        'iso_code' => 'GB',
        'color' => '#16A34A',
        'sort_order' => 1,
    ]);
});

/**
 * @param  array<int, string>  $dates
 */
function record(User $user, array $dates, ?int $countryId, bool $transport = false): void
{
    foreach ($dates as $date) {
        DayEntry::query()->create([
            'user_id' => $user->id,
            'date' => $date,
            'country_id' => $countryId,
            'is_transport' => $transport,
        ]);
    }
}

it('counts a day for its country, transport days included, and Grey for nobody', function () {
    record($this->user, ['2026-06-01', '2026-06-02'], $this->france->id);
    record($this->user, ['2026-06-03'], $this->france->id, transport: true);
    record($this->user, ['2026-06-04'], null);
    record($this->user, ['2026-06-20'], $this->france->id);

    $breakdown = (new BuildPresenceBreakdown)->forMonth($this->user->id, '2026-06');
    $tally = $breakdown->tallyFor($this->france->id);

    expect($tally->actual)->toBe(3)
        ->and($tally->planned)->toBe(1)
        ->and($tally->total())->toBe(4)
        ->and($breakdown->transportDays)->toBe(1)
        ->and($breakdown->undefinedDays)->toBe(26)
        ->and($breakdown->totalDays)->toBe(30);
});

it('counts every country over the selected country fiscal window', function () {
    record($this->user, ['2025-05-01'], $this->uk->id);
    record($this->user, ['2026-05-01'], $this->france->id);

    $breakdown = (new BuildPresenceBreakdown)
        ->forFiscalYear($this->user->id, new FiscalYear('2025-04-06', '2026-04-05'));

    expect($breakdown->tallyFor($this->uk->id)->total())->toBe(1)
        ->and($breakdown->tallyFor($this->france->id)->total())->toBe(0);
});

it('handles leap years', function () {
    $breakdown = (new BuildPresenceBreakdown)->forCalendarYear($this->user->id, 2024);

    expect($breakdown->totalDays)->toBe(366);
});

it('builds a Monday-first month grid with the layers a day can carry', function () {
    record($this->user, ['2026-06-10'], $this->france->id);
    record($this->user, ['2026-06-20'], $this->france->id);

    $cells = (new BuildMonthCalendar)->handle($this->user->id, '2026-06');

    $past = collect($cells)->firstWhere('date', '2026-06-10');
    $future = collect($cells)->firstWhere('date', '2026-06-20');
    $today = collect($cells)->firstWhere('date', '2026-06-15');

    expect($cells[0]->date)->toBe('2026-06-01')
        ->and(count($cells) % 7)->toBe(0)
        ->and($past->isFuture)->toBeFalse()
        ->and($past->background())->toContain('background-color')
        ->and($future->isFuture)->toBeTrue()
        ->and($future->background())->toContain('repeating-linear-gradient')
        ->and($today->isToday)->toBeTrue()
        ->and($today->isGrey())->toBeTrue()
        ->and($today->fillColor())->toBe(DayCell::GREY);
});

it('renders days of a closed period in pastel', function () {
    record($this->user, ['2025-06-10'], $this->france->id);
    (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    $cell = collect((new BuildMonthCalendar)->handle($this->user->id, '2025-06'))
        ->firstWhere('date', '2025-06-10');

    expect($cell->isClosed)->toBeTrue()
        ->and($cell->fillColor())->toBe(DayCell::mixWithWhite('#2563EB', 0.55))
        ->and($cell->fillColor())->not->toBe('#2563EB');
});

it('reorders the tap cycle', function () {
    (new ReorderCountries)->handle($this->user->id, [$this->uk->id, $this->france->id]);

    expect(Country::query()->forUser($this->user->id)->pluck('id')->all())
        ->toBe([$this->uk->id, $this->france->id]);
});

it('exports a breakdown as CSV', function () {
    record($this->user, ['2026-06-01'], $this->france->id);

    $csv = (new ExportBreakdownCsv)->handle(
        (new BuildPresenceBreakdown)->forMonth($this->user->id, '2026-06'),
    );

    expect($csv)->toContain('Country,Actual,Planned,Total')
        ->and($csv)->toContain('France,1,0,1');
});

it('reads the user world into the estimation engine input', function () {
    record($this->user, ['2026-06-01'], $this->france->id);
    record($this->user, ['2026-06-02'], null);

    $input = (new BuildEstimationInput)->handle($this->user->id);

    expect($input->today)->toBe('2026-06-15')
        ->and($input->assignments)->toBe(['2026-06-01' => $this->france->id])
        ->and($input->countries)->toHaveCount(2)
        ->and($input->countries[0]->maxDaysPerFiscalYear)->toBe(183);
});
