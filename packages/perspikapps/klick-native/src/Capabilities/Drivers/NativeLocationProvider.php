<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Illuminate\Support\Str;
use Native\Mobile\Geolocation;
use Perspikapps\KlickNative\Capabilities\Contracts\LocationProvider;
use Perspikapps\KlickNative\Support\DrainResult;
use Perspikapps\KlickNative\Support\Fix;
use Perspikapps\KlickNative\Support\LocationOptions;
use Perspikapps\KlickNative\Support\NativeRuntime;

/**
 * NativePHP background watch: fixes are buffered natively and survive
 * backgrounding, process death and reboot until drained.
 */
class NativeLocationProvider implements LocationProvider
{
    public function __construct(protected Geolocation $geolocation) {}

    public static function name(): string
    {
        return 'native';
    }

    public static function isSupported(): bool
    {
        return class_exists(Geolocation::class) && NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function start(LocationOptions $options, ?string $id = null): string
    {
        $watch = $this->geolocation->watchPosition($options->fineAccuracy)
            ->id($id ?? (string) Str::uuid())
            ->interval($options->intervalMs)
            ->minDistance($options->minDistanceMeters)
            ->background($options->background);

        $watch->start();

        return $watch->getId();
    }

    public function stop(string $id, bool $clearBuffer = false): void
    {
        $this->geolocation->stopBackgroundWatch($id, $clearBuffer);
        $this->geolocation->clearWatch($id);
    }

    public function activeStream(): ?string
    {
        return $this->geolocation->backgroundWatchStatus()['id'] ?? null;
    }

    public function drain(string $id, int $cursor = 0): DrainResult
    {
        $result = $this->geolocation->drainWatch($id, $cursor);

        return new DrainResult(
            array_values(array_map(Fix::fromArray(...), array_filter(
                $result['fixes'],
                fn ($fix) => is_array($fix) && isset($fix['latitude'], $fix['longitude']),
            ))),
            $result['cursor'],
        );
    }

    public function trim(string $id, int $upTo): void
    {
        $this->geolocation->trimWatch($id, $upTo);
    }

    public function supportsBackground(): bool
    {
        return true;
    }

    public function requestPermission(): void
    {
        $this->geolocation->requestPermissions()->get();
    }
}
