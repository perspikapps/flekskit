<?php

namespace Modules\Fiskal\Support\Estimation;

use Modules\Fiskal\Enums\Feasibility;

/**
 * The engine's answer: who spends which undefined day, and whether that is
 * even possible.
 *
 * The invariant the whole screen rests on: for every month,
 * sum(allocations across countries) + unallocated == undefined days.
 */
final readonly class EstimationResult
{
    /**
     * @param  array<int, string>  $months  Y-m keys, chronological
     * @param  array<string, int>  $undefinedByMonth
     * @param  array<string, int>  $unallocatedByMonth
     * @param  array<int, array<string, MonthPlan>>  $rows  country id => month key => plan
     * @param  array<int, BucketPlan>  $buckets
     */
    public function __construct(
        public Feasibility $feasibility,
        public array $months,
        public array $undefinedByMonth,
        public array $unallocatedByMonth,
        public array $rows,
        public array $buckets,
        public float $shiftTotal,
        public int $unallocatedTotal,
        public int $historyDays = 0,
        public int $historyYears = 0,
    ) {}

    public static function empty(): self
    {
        return new self(Feasibility::Fits, [], [], [], [], [], 0.0, 0);
    }

    /**
     * Tooltip text behind the historical rate column.
     */
    public function historyCaption(): string
    {
        return sprintf(
            'Based on %d defined days over %d years',
            $this->historyDays,
            $this->historyYears,
        );
    }

    /**
     * Headroom for the headroom strip: current fiscal year of each capped
     * country, keyed by country id.
     *
     * @return array<int, int>
     */
    public function headroomByCountry(): array
    {
        $headroom = [];

        foreach ($this->buckets as $bucket) {
            if ($bucket->maximum === null) {
                continue;
            }

            // Buckets are emitted current-fiscal-year first, so the first one
            // wins and the next year's bucket does not overwrite it.
            $headroom[$bucket->countryId] ??= $bucket->headroom();
        }

        return $headroom;
    }

    /**
     * @return array<int, BucketPlan>
     */
    public function bucketsFor(int $countryId): array
    {
        return array_values(array_filter(
            $this->buckets,
            fn (BucketPlan $bucket): bool => $bucket->countryId === $countryId,
        ));
    }

    /**
     * Messages under the feasibility banner.
     *
     * @param  array<int, EstimationCountry>  $countries
     * @return array<int, string>
     */
    public function messages(array $countries): array
    {
        $names = [];
        foreach ($countries as $country) {
            $names[$country->id] = $country->name;
        }

        $messages = [];

        if ($this->unallocatedTotal > 0) {
            $messages[] = sprintf(
                '%d days cannot be spent in any tracked country without exceeding a maximum.',
                $this->unallocatedTotal,
            );
        }

        foreach ($this->buckets as $bucket) {
            if ($bucket->overrun > 0) {
                $messages[] = sprintf(
                    '%s already exceeds its maximum by %d days in %s.',
                    $names[$bucket->countryId] ?? 'Country',
                    $bucket->overrun,
                    $bucket->label(),
                );
            }
        }

        if ($messages === [] && $this->shiftTotal > 0) {
            $messages[] = sprintf(
                '%d days must move away from your usual pattern.',
                (int) round($this->shiftTotal),
            );
        }

        return $messages;
    }
}
