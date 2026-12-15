<?php

namespace Modules\Fiskal\Support\Estimation;

/**
 * Everything the engine needs, and nothing it does not.
 *
 * `assignments` is a flat map of calendar date (YYYY-MM-DD) to country id, for
 * assigned days only. Grey days are simply absent — that is what makes them
 * the shared pool the engine allocates from.
 */
final readonly class EstimationInput
{
    /**
     * @param  array<int, EstimationCountry>  $countries
     * @param  array<string, int>  $assignments
     */
    public function __construct(
        public string $today,
        public array $countries,
        public array $assignments,
        public int $lookbackYears = 3,
        public float $decay = 0.7,
        public int $k = 10,
    ) {}

    /**
     * Cache key for memoising a result: any change to the inputs changes it.
     */
    public function fingerprint(): string
    {
        return md5(serialize([
            $this->today,
            array_map(
                fn (EstimationCountry $c): array => [
                    $c->id, $c->sortOrder, $c->maxDaysPerFiscalYear,
                    $c->fiscalYearStartMonth, $c->fiscalYearStartDay,
                ],
                $this->countries,
            ),
            $this->assignments,
            $this->lookbackYears,
            $this->decay,
            $this->k,
        ]));
    }
}
