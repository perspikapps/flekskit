<?php

namespace Perspikapps\KlickNative\Support;

/**
 * How a location stream should be sampled.
 */
final readonly class LocationOptions
{
    public function __construct(
        public int $intervalMs = 5000,
        public float $minDistanceMeters = 20,
        public bool $fineAccuracy = true,
        public bool $background = true,
    ) {}
}
