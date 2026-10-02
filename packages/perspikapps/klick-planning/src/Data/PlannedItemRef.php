<?php

namespace Perspikapps\KlickPlanning\Data;

/**
 * Opaque reference to an item stored by a planner, so consumers can
 * link to it (e.g. a trip linked to the mission it fulfils).
 */
final readonly class PlannedItemRef
{
    public function __construct(
        public string $planner,
        public int|string $id,
        public ?string $url = null,
    ) {}

    /**
     * Compact string form ("skedulr:42") suitable for a single column.
     */
    public function toString(): string
    {
        return $this->planner.':'.$this->id;
    }

    /**
     * Parse the compact string form produced by toString().
     */
    public static function fromString(string $value): self
    {
        [$planner, $id] = array_pad(explode(':', $value, 2), 2, '');

        return new self($planner, $id);
    }
}
