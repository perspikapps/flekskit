<?php

namespace Modules\Fiskal\Support;

use Modules\Fiskal\Models\FiscalClosure;

/**
 * The read-only calendar: every day covered by at least one closed period.
 *
 * Closures are declared per country but bite for every country — once a period
 * is closed, the days inside it are settled accounting and nothing may move.
 */
final class ClosedPeriods
{
    /**
     * @param  array<int, array{start: string, end: string}>  $ranges
     */
    private function __construct(private readonly array $ranges) {}

    public static function forUser(int $userId): self
    {
        return new self(
            FiscalClosure::query()
                ->forUser($userId)
                ->get(['period_start', 'period_end'])
                ->map(fn (FiscalClosure $closure): array => [
                    'start' => $closure->period_start,
                    'end' => $closure->period_end,
                ])
                ->all(),
        );
    }

    /**
     * @param  array<int, array{start: string, end: string}>  $ranges
     */
    public static function fromRanges(array $ranges): self
    {
        return new self($ranges);
    }

    public function isDayClosed(string $date): bool
    {
        foreach ($this->ranges as $range) {
            if ($date >= $range['start'] && $date <= $range['end']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether any day of the given window is closed — used to block edits that
     * span a range, such as deleting a country or moving a fiscal start.
     */
    public function overlaps(string $start, string $end): bool
    {
        foreach ($this->ranges as $range) {
            if ($range['start'] <= $end && $range['end'] >= $start) {
                return true;
            }
        }

        return false;
    }
}
