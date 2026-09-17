<?php

namespace Modules\Fiskal\Actions;

use DateInterval;
use DateTimeImmutable;
use Modules\Fiskal\Enums\Feasibility;
use Modules\Fiskal\Support\Estimation\BucketPlan;
use Modules\Fiskal\Support\Estimation\EstimationCountry;
use Modules\Fiskal\Support\Estimation\EstimationInput;
use Modules\Fiskal\Support\Estimation\EstimationResult;
use Modules\Fiskal\Support\Estimation\MonthPlan;
use Modules\Fiskal\Support\FiscalYear;

/**
 * Allocate every undefined future day to exactly one country, or to nobody.
 *
 * The engine is joint and mutually exclusive: the undefined days of a month are
 * one shared pool, so what one country gets another does not. It reads habits
 * from history, then bends them until every allowance holds — and reports
 * honestly when no amount of bending is enough.
 *
 * Pure by construction: it touches no database and no clock, which is what lets
 * the whole of section 5 be tested as arithmetic.
 */
class EstimatePresenceAllocation
{
    private const EPSILON = 1e-9;

    private const MAX_ITERATIONS = 100;

    /**
     * Results keyed by input fingerprint. The calendar recomputes the whole
     * horizon after every tap, so the same inputs must not be paid for twice
     * within a request.
     *
     * @var array<string, EstimationResult>
     */
    private static array $memo = [];

    public function handle(EstimationInput $input): EstimationResult
    {
        $fingerprint = $input->fingerprint();

        if (isset(self::$memo[$fingerprint])) {
            return self::$memo[$fingerprint];
        }

        return self::$memo[$fingerprint] = $this->compute($input);
    }

    /**
     * Drop the memo — for tests, and for long-running workers.
     */
    public static function flushMemo(): void
    {
        self::$memo = [];
    }

    private function compute(EstimationInput $input): EstimationResult
    {
        $countries = $this->sortedCountries($input->countries);
        $horizonEnd = $this->horizonEnd($countries, $input->today);

        if ($countries === [] || $horizonEnd === null || $horizonEnd < $input->today) {
            return EstimationResult::empty();
        }

        $months = $this->buildMonths($input, $horizonEnd);
        $buckets = $this->buildBuckets($countries, $input);
        $segments = $this->buildSegments($countries, $months, $buckets);
        [$rates, $lowData, $historyDays, $historyYears] = $this->historicalRates($countries, $input);

        $this->seedDemand($segments, $rates, $months);

        $unallocated = $this->allocate($segments, $buckets, $months, $rates);
        $unallocated = $this->round($segments, $buckets, $months, $unallocated, $countries);

        return $this->assemble(
            $countries, $months, $segments, $buckets, $unallocated,
            $rates, $lowData, $historyDays, $historyYears,
        );
    }

    /**
     * @param  array<int, EstimationCountry>  $countries
     * @return array<int, EstimationCountry>
     */
    private function sortedCountries(array $countries): array
    {
        usort(
            $countries,
            fn (EstimationCountry $a, EstimationCountry $b): int => [$a->sortOrder, $a->id] <=> [$b->sortOrder, $b->id],
        );

        return $countries;
    }

    /**
     * The horizon runs to the end of the last current fiscal year among the
     * countries that actually have something to overrun.
     *
     * @param  array<int, EstimationCountry>  $countries
     */
    private function horizonEnd(array $countries, string $today): ?string
    {
        $end = null;

        foreach ($countries as $country) {
            if (! $country->hasMaximum()) {
                continue;
            }

            $candidate = $country->fiscalYearContaining($today)->end;
            $end = $end === null ? $candidate : max($end, $candidate);
        }

        return $end;
    }

    /**
     * Split the horizon into calendar months, counting the undefined days and
     * the days already assigned to each country.
     *
     * @return array<string, array{key: string, start: string, end: string, undefined: array<int, string>, planned: array<int, int>, monthNumber: int}>
     */
    private function buildMonths(EstimationInput $input, string $horizonEnd): array
    {
        $months = [];
        $cursor = new DateTimeImmutable($input->today);
        $day1 = new DateInterval('P1D');

        while ($cursor->format('Y-m-d') <= $horizonEnd) {
            $windowEnd = min($cursor->format('Y-m-t'), $horizonEnd);
            $key = $cursor->format('Y-m');

            $undefined = [];
            $planned = [];
            $day = $cursor;

            while ($day->format('Y-m-d') <= $windowEnd) {
                $date = $day->format('Y-m-d');
                $countryId = $input->assignments[$date] ?? null;

                if ($countryId === null) {
                    $undefined[] = $date;
                } elseif ($date > $input->today) {
                    $planned[$countryId] = ($planned[$countryId] ?? 0) + 1;
                }

                $day = $day->add($day1);
            }

            $months[$key] = [
                'key' => $key,
                'start' => $cursor->format('Y-m-d'),
                'end' => $windowEnd,
                'undefined' => $undefined,
                'planned' => $planned,
                'monthNumber' => (int) $cursor->format('n'),
            ];

            $cursor = $cursor->modify('first day of next month');
        }

        return $months;
    }

    /**
     * One bucket per (capped country, fiscal year) the horizon touches, holding
     * the days already committed to it.
     *
     * @param  array<int, EstimationCountry>  $countries
     * @return array<string, array{country: int, fiscalYear: FiscalYear, maximum: int, actual: int, planned: int, remaining: int, overrun: int, saturated: bool, reachedCap: bool, demand: float, allocated: float}>
     */
    private function buildBuckets(array $countries, EstimationInput $input): array
    {
        $buckets = [];

        foreach ($countries as $country) {
            if (! $country->hasMaximum()) {
                continue;
            }

            $current = $country->fiscalYearContaining($input->today);

            foreach ([$current, $current->next($country->fiscalYearStartMonth, $country->fiscalYearStartDay)] as $year) {
                $actual = 0;
                $planned = 0;

                foreach ($input->assignments as $date => $countryId) {
                    if ($countryId !== $country->id || ! $year->contains($date)) {
                        continue;
                    }

                    $date <= $input->today ? $actual++ : $planned++;
                }

                $used = $actual + $planned;

                $buckets[$this->bucketKey($country->id, $year)] = [
                    'country' => $country->id,
                    'fiscalYear' => $year,
                    'maximum' => $country->maxDaysPerFiscalYear,
                    'actual' => $actual,
                    'planned' => $planned,
                    'remaining' => max(0, $country->maxDaysPerFiscalYear - $used),
                    'overrun' => max(0, $used - $country->maxDaysPerFiscalYear),
                    'saturated' => false,
                    'reachedCap' => false,
                    'demand' => 0.0,
                    'allocated' => 0.0,
                ];
            }
        }

        return $buckets;
    }

    private function bucketKey(int $countryId, FiscalYear $year): string
    {
        return $countryId.':'.$year->start;
    }

    /**
     * A cell of the plan matrix: one country's share of one month, further
     * split when the month straddles that country's fiscal year boundary so
     * every cell maps to exactly one bucket.
     *
     * @param  array<int, EstimationCountry>  $countries
     * @param  array<string, array<string, mixed>>  $months
     * @param  array<string, array<string, mixed>>  $buckets
     * @return array<int, array{country: int, month: string, bucket: ?string, weight: int, demand: float, x: float}>
     */
    private function buildSegments(array $countries, array $months, array $buckets): array
    {
        $segments = [];

        foreach ($months as $month) {
            foreach ($countries as $country) {
                if (! $country->hasMaximum()) {
                    $segments[] = [
                        'country' => $country->id,
                        'month' => $month['key'],
                        'bucket' => null,
                        'weight' => count($month['undefined']),
                        'demand' => 0.0,
                        'x' => 0.0,
                    ];

                    continue;
                }

                $weights = [];

                foreach ($month['undefined'] as $date) {
                    $key = $this->bucketKey($country->id, $country->fiscalYearContaining($date));
                    $weights[$key] = ($weights[$key] ?? 0) + 1;
                }

                foreach ($weights as $key => $weight) {
                    $segments[] = [
                        'country' => $country->id,
                        'month' => $month['key'],
                        // A day beyond the next fiscal year has no bucket to
                        // charge; it cannot happen inside the horizon, but if
                        // it ever did it must not silently escape the cap.
                        'bucket' => isset($buckets[$key]) ? $key : null,
                        'weight' => $weight,
                        'demand' => 0.0,
                        'x' => 0.0,
                    ];
                }
            }
        }

        return $segments;
    }

    /**
     * Recency-weighted historical rates: for each calendar month, how the user
     * has actually split their days between countries.
     *
     * Smoothed towards a per-country prior so a country with no history still
     * gets a positive rate, and so the rates of every month sum to exactly 1.
     *
     * @param  array<int, EstimationCountry>  $countries
     * @return array{0: array<int, array<int, float>>, 1: array<int, bool>, 2: int, 3: int}
     */
    private function historicalRates(array $countries, EstimationInput $input): array
    {
        $windows = $this->historyWindows($countries, $input);

        $hist = [];
        $definedByMonth = array_fill(1, 12, 0.0);
        $weightedTotal = [];
        $rawDefinedDays = 0;

        foreach ($countries as $country) {
            $hist[$country->id] = array_fill(1, 12, 0.0);
            $weightedTotal[$country->id] = 0.0;
        }

        foreach ($input->assignments as $date => $countryId) {
            if ($date >= $input->today || ! isset($hist[$countryId])) {
                continue;
            }

            foreach ($windows as $window) {
                if ($date < $window['start'] || $date > $window['end']) {
                    continue;
                }

                $month = (int) substr($date, 5, 2);
                $hist[$countryId][$month] += $window['weight'];
                $definedByMonth[$month] += $window['weight'];
                $weightedTotal[$countryId] += $window['weight'];
                $rawDefinedDays++;

                break;
            }
        }

        $historyTotal = array_sum($weightedTotal);
        $countryCount = count($countries);

        $prior = [];
        foreach ($countries as $country) {
            $prior[$country->id] = ($weightedTotal[$country->id] + 1) / ($historyTotal + $countryCount);
        }

        $rates = [];
        $lowData = [];

        for ($month = 1; $month <= 12; $month++) {
            $lowData[$month] = $definedByMonth[$month] < $input->k;
            $denominator = $definedByMonth[$month] + $input->k;
            $row = [];

            foreach ($countries as $country) {
                // No history for this month and no smoothing to fall back on:
                // the prior is all the information there is.
                $row[$country->id] = $denominator > 0
                    ? ($hist[$country->id][$month] + $input->k * $prior[$country->id]) / $denominator
                    : $prior[$country->id];
            }

            $sum = array_sum($row);

            foreach ($row as $countryId => $value) {
                $rates[$countryId][$month] = $sum > 0 ? $value / $sum : 1 / max(1, $countryCount);
            }
        }

        return [$rates, $lowData, $rawDefinedDays, count($windows)];
    }

    /**
     * The fiscal years history is read over: the elapsed part of the current
     * one, then the configured number of complete ones before it.
     *
     * Fiscal years differ per country, so the first country in the tap cycle
     * provides the reference calendar for ageing.
     *
     * @param  array<int, EstimationCountry>  $countries
     * @return array<int, array{start: string, end: string, weight: float}>
     */
    private function historyWindows(array $countries, EstimationInput $input): array
    {
        $reference = $countries[0];
        $year = $reference->fiscalYearContaining($input->today);
        $yesterday = (new DateTimeImmutable($input->today))->sub(new DateInterval('P1D'))->format('Y-m-d');

        $windows = [];

        for ($age = 0; $age <= $input->lookbackYears; $age++) {
            $end = $age === 0 ? min($year->end, $yesterday) : $year->end;

            if ($end >= $year->start) {
                $windows[] = [
                    'start' => $year->start,
                    'end' => $end,
                    'weight' => $input->decay ** $age,
                ];
            }

            $year = FiscalYear::containing(
                (new DateTimeImmutable($year->start))->sub(new DateInterval('P1D'))->format('Y-m-d'),
                $reference->fiscalYearStartMonth,
                $reference->fiscalYearStartDay,
            );
        }

        return $windows;
    }

    /**
     * Natural demand: what each country would take if no maximum existed.
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @param  array<int, array<int, float>>  $rates
     * @param  array<string, array<string, mixed>>  $months
     */
    private function seedDemand(array &$segments, array $rates, array $months): void
    {
        foreach ($segments as &$segment) {
            $monthNumber = $months[$segment['month']]['monthNumber'];
            $segment['demand'] = ($rates[$segment['country']][$monthNumber] ?? 0.0) * $segment['weight'];
            $segment['x'] = $segment['demand'];
        }

        unset($segment);
    }

    /**
     * Iterative water-filling: scale every bucket that overflows back to its
     * remaining allowance, hand the freed days to the countries that can still
     * take them, and repeat until every cap holds.
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @param  array<string, array<string, mixed>>  $buckets
     * @param  array<string, array<string, mixed>>  $months
     * @param  array<int, array<int, float>>  $rates
     * @return array<string, float>  unallocated days per month
     */
    private function allocate(array &$segments, array &$buckets, array $months, array $rates): array
    {
        $unallocated = array_fill_keys(array_keys($months), 0.0);
        for ($iteration = 0; $iteration < self::MAX_ITERATIONS; $iteration++) {
            $freed = array_fill_keys(array_keys($months), 0.0);
            $overflowed = false;

            foreach ($buckets as $key => &$bucket) {
                $total = 0.0;
                foreach ($segments as $segment) {
                    if ($segment['bucket'] === $key) {
                        $total += $segment['x'];
                    }
                }

                if ($total <= $bucket['remaining'] + self::EPSILON) {
                    // A bucket sitting exactly on its cap cannot absorb the
                    // days another bucket is about to release.
                    $bucket['saturated'] = $bucket['saturated']
                        || ($total > 0 && abs($total - $bucket['remaining']) <= self::EPSILON);

                    continue;
                }

                $overflowed = true;
                $bucket['saturated'] = true;
                $bucket['reachedCap'] = true;
                $scale = $total > 0 ? $bucket['remaining'] / $total : 0.0;

                foreach ($segments as &$segment) {
                    if ($segment['bucket'] !== $key) {
                        continue;
                    }

                    $removed = $segment['x'] * (1 - $scale);
                    $segment['x'] -= $removed;
                    $freed[$segment['month']] += $removed;
                }

                unset($segment);
            }

            unset($bucket);

            if (! $overflowed || array_sum($freed) < self::EPSILON) {
                break;
            }

            $this->redistribute($segments, $buckets, $months, $rates, $freed, $unallocated);
        }

        return $unallocated;
    }

    /**
     * Give the freed days of each month back to the countries whose bucket for
     * that month still has room, in proportion to their historical rate.
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @param  array<string, array<string, mixed>>  $buckets
     * @param  array<string, array<string, mixed>>  $months
     * @param  array<int, array<int, float>>  $rates
     * @param  array<string, float>  $freed
     * @param  array<string, float>  $unallocated
     */
    private function redistribute(
        array &$segments,
        array $buckets,
        array $months,
        array $rates,
        array $freed,
        array &$unallocated,
    ): void {
        foreach ($freed as $monthKey => $amount) {
            if ($amount < self::EPSILON) {
                continue;
            }

            $monthNumber = $months[$monthKey]['monthNumber'];
            $undefined = count($months[$monthKey]['undefined']);
            $weights = [];
            $total = 0.0;

            foreach ($segments as $index => $segment) {
                if ($segment['month'] !== $monthKey) {
                    continue;
                }

                if ($segment['bucket'] !== null && $buckets[$segment['bucket']]['saturated']) {
                    continue;
                }

                $share = ($rates[$segment['country']][$monthNumber] ?? 0.0)
                    * ($undefined > 0 ? $segment['weight'] / $undefined : 0.0);

                if ($share <= 0) {
                    continue;
                }

                $weights[$index] = $share;
                $total += $share;
            }

            if ($total <= 0) {
                // Nobody left who may take these days: the month cannot be
                // fully spent in a tracked country.
                $unallocated[$monthKey] += $amount;

                continue;
            }

            foreach ($weights as $index => $share) {
                $segments[$index]['x'] += $amount * $share / $total;
            }
        }
    }

    /**
     * Turn the fractional allocation into whole days without breaking either
     * invariant: each month's row still sums to its undefined days, and no
     * bucket ends up over its cap.
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @param  array<string, array<string, mixed>>  $buckets
     * @param  array<string, array<string, mixed>>  $months
     * @param  array<string, float>  $unallocated
     * @param  array<int, EstimationCountry>  $countries
     * @return array<string, int>
     */
    private function round(
        array &$segments,
        array $buckets,
        array $months,
        array $unallocated,
        array $countries,
    ): array {
        $order = [];
        foreach ($countries as $position => $country) {
            $order[$country->id] = $position;
        }

        $rounded = [];

        foreach ($months as $monthKey => $month) {
            $target = count($month['undefined']);
            $cells = [];

            foreach ($segments as $index => $segment) {
                if ($segment['month'] === $monthKey) {
                    $cells[] = ['index' => $index, 'value' => $segment['x'], 'rank' => $order[$segment['country']] ?? PHP_INT_MAX];
                }
            }

            $cells[] = ['index' => null, 'value' => $unallocated[$monthKey] ?? 0.0, 'rank' => PHP_INT_MAX];

            $assigned = $this->largestRemainder($cells, $target);
            $assigned = $this->repairCaps($assigned, $cells, $segments, $buckets, $monthKey);

            foreach ($assigned as $position => $value) {
                $index = $cells[$position]['index'];

                if ($index === null) {
                    $rounded[$monthKey] = $value;

                    continue;
                }

                $segments[$index]['x'] = (float) $value;
            }

            $rounded[$monthKey] ??= 0;
        }

        return $rounded;
    }

    /**
     * Largest remainder method, ties broken by country sort order.
     *
     * @param  array<int, array{index: ?int, value: float, rank: int}>  $cells
     * @return array<int, int>
     */
    private function largestRemainder(array $cells, int $target): array
    {
        $assigned = [];
        $total = 0;

        foreach ($cells as $position => $cell) {
            $assigned[$position] = (int) floor($cell['value'] + self::EPSILON);
            $total += $assigned[$position];
        }

        $remaining = $target - $total;

        if ($remaining <= 0) {
            return $assigned;
        }

        $order = array_keys($cells);
        usort($order, function (int $a, int $b) use ($cells): int {
            $fractionA = $cells[$a]['value'] - floor($cells[$a]['value'] + self::EPSILON);
            $fractionB = $cells[$b]['value'] - floor($cells[$b]['value'] + self::EPSILON);

            return [$fractionB, $cells[$a]['rank']] <=> [$fractionA, $cells[$b]['rank']];
        });

        foreach ($order as $position) {
            if ($remaining <= 0) {
                break;
            }

            $assigned[$position]++;
            $remaining--;
        }

        return $assigned;
    }

    /**
     * Rounding can push a bucket one day over its cap. Move that day to the
     * best-placed cell of the same month that still has room, so the row total
     * is preserved.
     *
     * @param  array<int, int>  $assigned
     * @param  array<int, array{index: ?int, value: float, rank: int}>  $cells
     * @param  array<int, array<string, mixed>>  $segments
     * @param  array<string, array<string, mixed>>  $buckets
     * @return array<int, int>
     */
    private function repairCaps(array $assigned, array $cells, array $segments, array $buckets, string $monthKey): array
    {
        for ($guard = 0; $guard < 100; $guard++) {
            $totals = [];

            foreach ($cells as $position => $cell) {
                $index = $cell['index'];

                if ($index === null || $segments[$index]['bucket'] === null) {
                    continue;
                }

                $totals[$segments[$index]['bucket']][$position] = $assigned[$position];
            }

            $donor = null;
            $donorBucket = null;

            foreach ($totals as $bucketKey => $positions) {
                // Days committed by earlier months of the same bucket count
                // against the cap as well.
                $committed = 0;
                foreach ($segments as $index => $segment) {
                    if ($segment['bucket'] === $bucketKey && $segment['month'] !== $monthKey) {
                        $committed += (int) round($segment['x']);
                    }
                }

                if ($committed + array_sum($positions) <= $buckets[$bucketKey]['remaining']) {
                    continue;
                }

                foreach ($positions as $position => $value) {
                    if ($value <= 0) {
                        continue;
                    }

                    if ($donor === null || $this->fraction($cells[$position]) < $this->fraction($cells[$donor])) {
                        $donor = $position;
                        $donorBucket = $bucketKey;
                    }
                }
            }

            if ($donor === null) {
                return $assigned;
            }

            $receiver = null;

            foreach ($cells as $position => $cell) {
                if ($position === $donor) {
                    continue;
                }

                $index = $cell['index'];
                $bucketKey = $index === null ? null : $segments[$index]['bucket'];

                if ($bucketKey !== null) {
                    $committed = 0;
                    foreach ($segments as $otherIndex => $segment) {
                        if ($segment['bucket'] === $bucketKey && $segment['month'] !== $monthKey) {
                            $committed += (int) round($segment['x']);
                        }
                    }

                    $bucketTotal = $committed + array_sum($totals[$bucketKey] ?? []);

                    if ($bucketKey === $donorBucket || $bucketTotal >= $buckets[$bucketKey]['remaining']) {
                        continue;
                    }
                }

                if ($receiver === null || $this->fraction($cell) > $this->fraction($cells[$receiver])) {
                    $receiver = $position;
                }
            }

            if ($receiver === null) {
                return $assigned;
            }

            $assigned[$donor]--;
            $assigned[$receiver]++;
        }

        return $assigned;
    }

    /**
     * @param  array{index: ?int, value: float, rank: int}  $cell
     */
    private function fraction(array $cell): float
    {
        return $cell['value'] - floor($cell['value'] + self::EPSILON);
    }

    /**
     * @param  array<int, EstimationCountry>  $countries
     * @param  array<string, array<string, mixed>>  $months
     * @param  array<int, array<string, mixed>>  $segments
     * @param  array<string, array<string, mixed>>  $buckets
     * @param  array<string, int>  $unallocated
     * @param  array<int, array<int, float>>  $rates
     * @param  array<int, bool>  $lowData
     */
    private function assemble(
        array $countries,
        array $months,
        array $segments,
        array $buckets,
        array $unallocated,
        array $rates,
        array $lowData,
        int $historyDays,
        int $historyYears,
    ): EstimationResult {
        $rows = [];
        $undefinedByMonth = [];
        $shiftTotal = 0.0;

        foreach ($months as $monthKey => $month) {
            $undefinedByMonth[$monthKey] = count($month['undefined']);
        }

        foreach ($countries as $country) {
            foreach ($months as $monthKey => $month) {
                $allocated = 0;
                $demand = 0.0;

                foreach ($segments as $segment) {
                    if ($segment['country'] !== $country->id || $segment['month'] !== $monthKey) {
                        continue;
                    }

                    $allocated += (int) round($segment['x']);
                    $demand += $segment['demand'];
                }

                $shiftTotal += max(0.0, $demand - $allocated);

                $rows[$country->id][$monthKey] = new MonthPlan(
                    month: $monthKey,
                    undefinedDays: $undefinedByMonth[$monthKey],
                    planned: $month['planned'][$country->id] ?? 0,
                    rate: $rates[$country->id][$month['monthNumber']] ?? 0.0,
                    demand: $demand,
                    allocated: $allocated,
                    lowData: $lowData[$month['monthNumber']] ?? true,
                );
            }
        }

        $bucketPlans = [];

        foreach ($buckets as $key => $bucket) {
            $allocated = 0;
            $demand = 0.0;

            foreach ($segments as $segment) {
                if ($segment['bucket'] === $key) {
                    $allocated += (int) round($segment['x']);
                    $demand += $segment['demand'];
                }
            }

            $bucketPlans[] = new BucketPlan(
                countryId: $bucket['country'],
                fiscalYear: $bucket['fiscalYear'],
                maximum: $bucket['maximum'],
                actual: $bucket['actual'],
                planned: $bucket['planned'],
                naturalTotal: $bucket['actual'] + $bucket['planned'] + $demand,
                allocated: $allocated,
                remaining: $bucket['remaining'],
                overrun: $bucket['overrun'],
                reachedCap: $bucket['reachedCap'],
            );
        }

        $unallocatedTotal = array_sum($unallocated);
        $hasOverrun = array_sum(array_column($buckets, 'overrun')) > 0;

        $feasibility = match (true) {
            $unallocatedTotal > 0 || $hasOverrun => Feasibility::Infeasible,
            $shiftTotal > self::EPSILON => Feasibility::FitsWithAdjustments,
            default => Feasibility::Fits,
        };

        return new EstimationResult(
            feasibility: $feasibility,
            months: array_keys($months),
            undefinedByMonth: $undefinedByMonth,
            unallocatedByMonth: $unallocated,
            rows: $rows,
            buckets: $bucketPlans,
            shiftTotal: $shiftTotal,
            unallocatedTotal: (int) $unallocatedTotal,
            historyDays: $historyDays,
            historyYears: $historyYears,
        );
    }
}
