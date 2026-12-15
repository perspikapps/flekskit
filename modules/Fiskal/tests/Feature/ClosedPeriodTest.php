<?php

namespace Modules\Fiskal\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Fiskal\Actions\CloseFiscalPeriod;
use Modules\Fiskal\Actions\CycleDayCountry;
use Modules\Fiskal\Actions\DeleteCountry;
use Modules\Fiskal\Actions\ListFiscalPeriods;
use Modules\Fiskal\Actions\ReopenFiscalPeriod;
use Modules\Fiskal\Actions\ToggleDayLock;
use Modules\Fiskal\Actions\ToggleDayTransport;
use Modules\Fiskal\Actions\UpdateCountryFiscalStart;
use Modules\Fiskal\Exceptions\CountryInClosedPeriodException;
use Modules\Fiskal\Exceptions\FiscalPeriodClosedException;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Models\FiscalClosure;
use Modules\Fiskal\Support\ClosedPeriods;
use Modules\Fiskal\Support\FiscalYear;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->france = Country::factory()->for($this->user)->create([
        'name' => 'France',
        'iso_code' => 'FR',
        'color' => '#2563EB',
        'sort_order' => 0,
    ]);

    $this->uk = Country::factory()->for($this->user)->create([
        'name' => 'United Kingdom',
        'iso_code' => 'GB',
        'color' => '#16A34A',
        'sort_order' => 1,
    ]);
});

it('makes every day of a closed period read only, whichever country closed it', function () {
    (new CycleDayCountry)->handle($this->user->id, '2025-06-01');

    (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    expect(fn () => (new CycleDayCountry)->handle($this->user->id, '2025-06-01'))
        ->toThrow(FiscalPeriodClosedException::class)
        ->and(fn () => (new ToggleDayLock)->handle($this->user->id, '2025-06-01'))
        ->toThrow(FiscalPeriodClosedException::class)
        ->and(fn () => (new ToggleDayTransport)->handle($this->user->id, '2025-08-02'))
        ->toThrow(FiscalPeriodClosedException::class);
});

it('reports a day as closed when any country has closed a period covering it', function () {
    (new CloseFiscalPeriod)->handle($this->uk, new FiscalYear('2025-04-06', '2026-04-05'));

    $closed = ClosedPeriods::forUser($this->user->id);

    expect($closed->isDayClosed('2025-04-05'))->toBeFalse()
        ->and($closed->isDayClosed('2025-04-06'))->toBeTrue()
        ->and($closed->isDayClosed('2026-04-05'))->toBeTrue()
        ->and($closed->isDayClosed('2026-04-06'))->toBeFalse();
});

it('refuses writes to a closed day at the database level too', function () {
    (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    expect(fn () => DayEntry::query()->insert([
        'user_id' => $this->user->id,
        'date' => '2025-06-01',
        'country_id' => $this->france->id,
        'is_locked' => false,
        'is_transport' => false,
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

it('leaves days outside the closed period editable', function () {
    (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    expect((new CycleDayCountry)->handle($this->user->id, '2026-06-01')->country_id)
        ->toBe($this->france->id);
});

it('refuses to delete a country holding days inside a closed period', function () {
    (new CycleDayCountry)->handle($this->user->id, '2025-06-01');
    (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    expect(fn () => (new DeleteCountry)->handle($this->france))
        ->toThrow(CountryInClosedPeriodException::class);
});

it('refuses to move the fiscal start of a country with closed periods', function () {
    (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    expect(fn () => (new UpdateCountryFiscalStart)->handle($this->france, 6, 4))
        ->toThrow(CountryInClosedPeriodException::class);
});

it('reopens a period only when its label is typed back', function () {
    $closure = (new CloseFiscalPeriod)->handle($this->france, new FiscalYear('2025-01-01', '2025-12-31'));

    expect(fn () => (new ReopenFiscalPeriod)->handle($closure, 'nope'))
        ->toThrow(\InvalidArgumentException::class);

    (new ReopenFiscalPeriod)->handle($closure, '2025');

    expect(FiscalClosure::query()->count())->toBe(0)
        ->and((new CycleDayCountry)->handle($this->user->id, '2025-06-01')->country_id)
        ->toBe($this->france->id);
});

it('lists a country fiscal years from the first recorded day to the current one', function () {
    $this->travelTo('2026-06-15');

    (new CycleDayCountry)->handle($this->user->id, '2024-05-01');

    $periods = (new ListFiscalPeriods)->handle($this->france->fresh());

    expect($periods)->toHaveCount(3)
        ->and($periods[0]->label())->toBe('2026')
        ->and($periods[0]->isCurrent)->toBeTrue()
        ->and($periods[2]->label())->toBe('2024')
        ->and($periods[2]->status())->toBe('Open');
});

it('moves the days of a deleted country to another one, or back to Grey', function () {
    (new CycleDayCountry)->handle($this->user->id, '2026-05-01');

    (new DeleteCountry)->handle($this->france->fresh(), $this->uk->id);

    expect(DayEntry::query()->where('date', '2026-05-01')->first()->country_id)->toBe($this->uk->id);

    (new DeleteCountry)->handle($this->uk->fresh(), null);

    expect(DayEntry::query()->where('date', '2026-05-01')->first()->country_id)->toBeNull()
        ->and(Country::query()->count())->toBe(0);
});
