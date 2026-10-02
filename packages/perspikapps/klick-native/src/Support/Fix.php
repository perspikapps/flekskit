<?php

namespace Perspikapps\KlickNative\Support;

use Carbon\CarbonImmutable;

/**
 * A single location fix, whatever produced it (native buffer, browser, fake).
 */
final readonly class Fix
{
    public function __construct(
        public float $latitude,
        public float $longitude,
        public CarbonImmutable $recordedAt,
        public ?float $accuracy = null,
        public ?float $speed = null,
        public ?float $heading = null,
        public ?float $altitude = null,
        public ?string $provider = null,
    ) {}

    /**
     * Build from the associative shape NativePHP and the browser bridge emit
     * (latitude, longitude, accuracy, speed, heading, altitude, timestamp in ms or s).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $timestamp = $data['timestamp'] ?? $data['recorded_at'] ?? null;

        $recordedAt = match (true) {
            is_numeric($timestamp) && (float) $timestamp > 1e11 => CarbonImmutable::createFromTimestampMs((float) $timestamp),
            is_numeric($timestamp) => CarbonImmutable::createFromTimestamp((float) $timestamp),
            is_string($timestamp) => CarbonImmutable::parse($timestamp),
            default => CarbonImmutable::now(),
        };

        $number = static fn (string $key): ?float => isset($data[$key]) && is_numeric($data[$key]) ? (float) $data[$key] : null;
        // iOS reports -1 for unknown speed/heading/accuracy.
        $positive = static fn (string $key): ?float => ($value = $number($key)) !== null && $value >= 0 ? $value : null;

        return new self(
            latitude: (float) $data['latitude'],
            longitude: (float) $data['longitude'],
            recordedAt: $recordedAt->utc(),
            accuracy: $positive('accuracy'),
            speed: $positive('speed'),
            heading: $positive('heading'),
            altitude: $number('altitude'),
            provider: isset($data['provider']) ? (string) $data['provider'] : null,
        );
    }

    /**
     * @return array<string, float|string|null>
     */
    public function toArray(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'recorded_at' => $this->recordedAt->toIso8601ZuluString('millisecond'),
            'accuracy' => $this->accuracy,
            'speed' => $this->speed,
            'heading' => $this->heading,
            'altitude' => $this->altitude,
            'provider' => $this->provider,
        ];
    }
}
