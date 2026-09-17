<?php

namespace Modules\Fiskal\Tests\Unit;

use Modules\Fiskal\Actions\EstimatePresenceAllocation;
use Modules\Fiskal\Enums\Feasibility;
use Modules\Fiskal\Support\Estimation\EstimationCountry;
use Modules\Fiskal\Support\Estimation\EstimationInput;

/**
 * The allocation engine, exercised as pure arithmetic.
 *
 * The scenarios use December 2026 as a one-month horizon (calendar fiscal year,
 * today = 1 December) with history in December 2025, and k = 0 so the rates
 * follow that history exactly instead of being pulled towards the prior.
 */

/**
 * @param  array<int, EstimationCountry>  $countries
 * @param  array<string, int>  $assignments
 */
function estimate(array $countries, array $assignments, string $today = '2026-12-01', int $k = 0): \Modules\Fiskal\Support\Estimation\EstimationResult
{
    EstimatePresenceAllocation::flushMemo();

    return (new EstimatePresenceAllocation)->handle(new EstimationInput(
        today: $today,
        countries: $countries,
        assignments: $assignments,
        lookbackYears: 3,
        decay: 0.7,
        k: $k,
    ));
}

/**
 * Assign a run of days in one month to one country.
 *
 * @param  array<string, int>  $assignments
 */
function assign(array &$assignments, string $month, int $from, int $to, int $countryId): void
{
    for ($day = $from; $day <= $to; $day++) {
        $assignments[sprintf('%s-%02d', $month, $day)] = $countryId;
    }
}

it('fills an uncapped country with the days a capped one cannot take', function () {
    $assignments = [];
    assign($assignments, '2025-12', 1, 24, 1);
    assign($assignments, '2025-12', 25, 30, 2);
    // Park the 31st so exactly 30 days stay undefined.
    assign($assignments, '2026-12', 31, 31, 2);

    $result = estimate([
        new EstimationCountry(1, 'A', '#2563EB', 0, 20),
        new EstimationCountry(2, 'B', '#16A34A', 1, null),
    ], $assignments);

    expect($result->rows[1]['2026-12']->allocated)->toBe(20)
        ->and($result->rows[2]['2026-12']->allocated)->toBe(10)
        ->and($result->unallocatedTotal)->toBe(0)
        ->and($result->feasibility)->toBe(Feasibility::FitsWithAdjustments)
        ->and(round($result->shiftTotal, 6))->toBe(4.0);
});

it('leaves days unallocated when every country is capped out', function () {
    $assignments = [];
    assign($assignments, '2025-12', 1, 24, 1);
    assign($assignments, '2025-12', 25, 30, 2);
    assign($assignments, '2026-12', 31, 31, 1);

    $result = estimate([
        // Maximum 21 with the parked day already spent leaves R = 20.
        new EstimationCountry(1, 'A', '#2563EB', 0, 21),
        new EstimationCountry(2, 'B', '#16A34A', 1, 5),
    ], $assignments);

    expect($result->rows[1]['2026-12']->allocated)->toBe(20)
        ->and($result->rows[2]['2026-12']->allocated)->toBe(5)
        ->and($result->unallocatedTotal)->toBe(5)
        ->and($result->feasibility)->toBe(Feasibility::Infeasible);
});

it('spreads a cap across months in proportion to the demand it has to cut', function () {
    $assignments = [];
    // November history 0.9 / 0.1, December history 0.4 / 0.6.
    assign($assignments, '2025-11', 1, 18, 1);
    assign($assignments, '2025-11', 19, 20, 2);
    assign($assignments, '2025-12', 1, 8, 1);
    assign($assignments, '2025-12', 9, 20, 2);
    // Leave 10 undefined days in each month of the horizon.
    assign($assignments, '2026-11', 11, 30, 2);
    assign($assignments, '2026-12', 11, 31, 2);

    $result = estimate([
        new EstimationCountry(1, 'A', '#2563EB', 0, 10),
        new EstimationCountry(2, 'B', '#16A34A', 1, null),
    ], $assignments, '2026-11-01');

    expect($result->undefinedByMonth['2026-11'])->toBe(10)
        ->and($result->undefinedByMonth['2026-12'])->toBe(10)
        ->and($result->rows[1]['2026-11']->allocated)->toBe(7)
        ->and($result->rows[1]['2026-12']->allocated)->toBe(3)
        ->and($result->rows[2]['2026-11']->allocated)->toBe(3)
        ->and($result->rows[2]['2026-12']->allocated)->toBe(7);
});

it('keeps every month row summing to its undefined days', function () {
    mt_srand(20260917);

    foreach (range(1, 30) as $trial) {
        [$countries, $assignments] = randomScenario();

        $result = estimate($countries, $assignments, '2026-06-15', 10);

        foreach ($result->months as $month) {
            $sum = $result->unallocatedByMonth[$month];

            foreach ($countries as $country) {
                $sum += $result->rows[$country->id][$month]->allocated;
            }

            expect($sum)->toBe($result->undefinedByMonth[$month]);
        }
    }
});

it('never lets a bucket exceed its remaining allowance after rounding', function () {
    mt_srand(17092026);

    foreach (range(1, 30) as $trial) {
        [$countries, $assignments] = randomScenario();

        $result = estimate($countries, $assignments, '2026-06-15', 10);

        foreach ($result->buckets as $bucket) {
            expect($bucket->allocated)->toBeLessThanOrEqual($bucket->remaining);
        }
    }
});

it('treats future days assigned in the calendar as hard constraints', function () {
    $history = [];
    assign($history, '2025-12', 1, 15, 1);
    assign($history, '2025-12', 16, 20, 2);

    $countries = [
        new EstimationCountry(1, 'A', '#2563EB', 0, 20),
        new EstimationCountry(2, 'B', '#16A34A', 1, null),
    ];

    $before = estimate($countries, $history);

    $after = $history;
    assign($after, '2026-12', 20, 24, 1);

    $result = estimate($countries, $after);

    expect($result->undefinedByMonth['2026-12'])->toBe($before->undefinedByMonth['2026-12'] - 5)
        ->and($result->bucketsFor(1)[0]->remaining)->toBe($before->bucketsFor(1)[0]->remaining - 5)
        ->and($result->rows[1]['2026-12']->planned)->toBe(5);
});

it('reports an existing overrun instead of allocating more days to it', function () {
    $assignments = [];
    assign($assignments, '2026-11', 1, 8, 1);

    $result = estimate([
        new EstimationCountry(1, 'A', '#2563EB', 0, 5),
        new EstimationCountry(2, 'B', '#16A34A', 1, null),
    ], $assignments);

    $bucket = $result->bucketsFor(1)[0];

    expect($bucket->remaining)->toBe(0)
        ->and($bucket->overrun)->toBe(3)
        ->and($result->rows[1]['2026-12']->allocated)->toBe(0)
        ->and($result->feasibility)->toBe(Feasibility::Infeasible);
});

it('gives a country with no history a positive rate, with rates summing to one', function () {
    $assignments = [];
    assign($assignments, '2025-12', 1, 20, 1);

    $result = estimate([
        new EstimationCountry(1, 'A', '#2563EB', 0, 200),
        new EstimationCountry(2, 'B', '#16A34A', 1, null),
    ], $assignments, '2026-12-01', 10);

    $rateA = $result->rows[1]['2026-12']->rate;
    $rateB = $result->rows[2]['2026-12']->rate;

    expect($rateB)->toBeGreaterThan(0)
        ->and(round($rateA + $rateB, 9))->toBe(1.0);
});

it('maps a month straddling a fiscal start to two buckets', function () {
    // The UK fiscal year starts on 6 April, so April 2026 belongs to two of
    // them. France carries the horizon to 31 December so both are inside it.
    $result = estimate([
        new EstimationCountry(1, 'UK', '#2563EB', 0, 183, 4, 6),
        new EstimationCountry(2, 'FR', '#16A34A', 1, 183, 1, 1),
    ], [], '2026-04-01', 10);

    $buckets = $result->bucketsFor(1);

    expect($buckets)->toHaveCount(2)
        ->and($buckets[0]->fiscalYear->end)->toBe('2026-04-05')
        ->and($buckets[1]->fiscalYear->start)->toBe('2026-04-06')
        ->and($buckets[0]->allocated)->toBeGreaterThan(0)
        ->and($buckets[1]->allocated)->toBeGreaterThan(0);
});

it('computes a two year horizon for five countries well inside the frame budget', function () {
    $countries = [];
    for ($index = 1; $index <= 5; $index++) {
        $countries[] = new EstimationCountry($index, "C{$index}", '#2563EB', $index - 1, 100, 7, 1);
    }

    $assignments = [];
    for ($year = 2023; $year <= 2026; $year++) {
        for ($month = 1; $month <= 12; $month++) {
            for ($day = 1; $day <= 15; $day++) {
                $assignments[sprintf('%d-%02d-%02d', $year, $month, $day)] = ($day % 5) + 1;
            }
        }
    }

    EstimatePresenceAllocation::flushMemo();

    $start = microtime(true);
    (new EstimatePresenceAllocation)->handle(new EstimationInput('2026-07-01', $countries, $assignments, 3, 0.7, 10));
    $elapsed = (microtime(true) - $start) * 1000;

    expect($elapsed)->toBeLessThan(50.0);
});

/**
 * A random but valid world: a few countries, some capped, with history and
 * some days already assigned in the horizon.
 *
 * @return array{0: array<int, EstimationCountry>, 1: array<string, int>}
 */
function randomScenario(): array
{
    $countries = [];
    $countryCount = mt_rand(2, 4);

    for ($index = 1; $index <= $countryCount; $index++) {
        $countries[] = new EstimationCountry(
            $index,
            "C{$index}",
            '#2563EB',
            $index - 1,
            mt_rand(0, 1) ? mt_rand(5, 120) : null,
        );
    }

    $assignments = [];

    foreach ([2025, 2026] as $year) {
        for ($month = 1; $month <= 12; $month++) {
            $days = $year === 2025 ? mt_rand(0, 20) : mt_rand(0, 10);

            for ($day = 1; $day <= $days; $day++) {
                $assignments[sprintf('%d-%02d-%02d', $year, $month, $day)] = mt_rand(1, $countryCount);
            }
        }
    }

    return [$countries, $assignments];
}
