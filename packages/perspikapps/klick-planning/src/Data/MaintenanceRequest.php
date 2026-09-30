<?php

namespace Perspikapps\KlickPlanning\Data;

use Carbon\CarbonImmutable;

/**
 * Request to plan maintenance on an asset.
 */
final readonly class MaintenanceRequest
{
    public function __construct(
        public PlanningAsset $asset,
        public string $title,
        public CarbonImmutable $dueAt,
        public ?string $notes = null,
        public ?int $assigneeUserId = null,
        public ?int $createdBy = null,
    ) {}
}
