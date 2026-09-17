<?php

namespace Modules\Fiskal\Tests\Unit;

use Modules\Fiskal\Support\FiscalYear;

it('resolves the calendar year for a 1 January start', function () {
    $year = FiscalYear::containing('2026-07-15', 1, 1);

    expect($year->start)->toBe('2026-01-01')
        ->and($year->end)->toBe('2026-12-31')
        ->and($year->label())->toBe('2026');
});

it('resolves the UK fiscal year on either side of 6 April', function () {
    expect(FiscalYear::containing('2026-04-05', 4, 6)->start)->toBe('2025-04-06')
        ->and(FiscalYear::containing('2026-04-06', 4, 6)->start)->toBe('2026-04-06')
        ->and(FiscalYear::containing('2026-04-06', 4, 6)->end)->toBe('2027-04-05')
        ->and(FiscalYear::containing('2026-04-06', 4, 6)->label())->toBe('FY 2026-27');
});

it('clamps a start day past the end of its month', function () {
    // 31 February is not a date; February's last day is.
    expect(FiscalYear::containing('2026-06-01', 2, 31)->start)->toBe('2026-02-28')
        ->and(FiscalYear::containing('2024-06-01', 2, 31)->start)->toBe('2024-02-29');
});

it('counts leap days', function () {
    expect(FiscalYear::containing('2024-05-01', 1, 1)->days())->toBe(366)
        ->and(FiscalYear::containing('2026-05-01', 1, 1)->days())->toBe(365);
});

it('walks to the next fiscal year', function () {
    $year = FiscalYear::containing('2026-07-15', 7, 1);

    expect($year->start)->toBe('2026-07-01')
        ->and($year->next(7, 1)->start)->toBe('2027-07-01')
        ->and($year->contains('2027-06-30'))->toBeTrue()
        ->and($year->contains('2027-07-01'))->toBeFalse();
});
