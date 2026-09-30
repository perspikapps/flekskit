<?php

namespace Perspikapps\KlickPlanning\Data;

use Carbon\CarbonImmutable;
use Perspikapps\KlickPlanning\Enums\PlannedItemStatus;

/**
 * A unit of planned work (a delivery round, a maintenance visit, ...).
 */
final readonly class PlannedMission
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public PlannedItemRef $reference,
        public string $title,
        public ?CarbonImmutable $start,
        public ?CarbonImmutable $end,
        public PlannedItemStatus $status,
        public ?PlanningSubject $subject = null,
        public ?PlanningAsset $asset = null,
        public array $meta = [],
    ) {}
}
