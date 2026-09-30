<?php

namespace Perspikapps\KlickNative\Capabilities;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Perspikapps\KlickNative\Capabilities\Contracts\Biometrics;
use Perspikapps\KlickNative\Capabilities\Contracts\CapabilityDriver;
use Perspikapps\KlickNative\Capabilities\Contracts\Connectivity;
use Perspikapps\KlickNative\Capabilities\Contracts\DeviceInfoProvider;
use Perspikapps\KlickNative\Capabilities\Contracts\DeviceIntegrity;
use Perspikapps\KlickNative\Capabilities\Contracts\LocationProvider;
use Perspikapps\KlickNative\Capabilities\Contracts\PushTokenProvider;
use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;
use Perspikapps\KlickNative\Support\CapabilityStatus;

/**
 * Resolves the driver serving each device capability, following
 * config('klick-native.capabilities.*'): "auto" takes the first supported
 * candidate, a driver name pins one.
 */
class CapabilityManager
{
    /**
     * Capability key => contract every driver must implement.
     *
     * @var array<string, class-string<CapabilityDriver>>
     */
    public const CONTRACTS = [
        'location' => LocationProvider::class,
        'secure_store' => SecureStore::class,
        'biometrics' => Biometrics::class,
        'push' => PushTokenProvider::class,
        'connectivity' => Connectivity::class,
        'device_info' => DeviceInfoProvider::class,
        'integrity' => DeviceIntegrity::class,
    ];

    /**
     * Capability key => driver used by fake().
     *
     * @var array<string, class-string<CapabilityDriver>>
     */
    public const FAKES = [
        'location' => Drivers\FakeLocationProvider::class,
        'secure_store' => Drivers\ArraySecureStore::class,
        'biometrics' => Drivers\FakeBiometrics::class,
        'push' => Drivers\FakePushTokenProvider::class,
        'connectivity' => Drivers\FakeConnectivity::class,
        'device_info' => Drivers\FakeDeviceInfoProvider::class,
        'integrity' => Drivers\NullDeviceIntegrity::class,
    ];

    /** @var array<string, CapabilityDriver> */
    protected array $resolved = [];

    public function __construct(protected Container $container) {}

    public function location(): LocationProvider
    {
        return $this->resolve('location');
    }

    public function secureStore(): SecureStore
    {
        return $this->resolve('secure_store');
    }

    public function biometrics(): Biometrics
    {
        return $this->resolve('biometrics');
    }

    public function push(): PushTokenProvider
    {
        return $this->resolve('push');
    }

    public function connectivity(): Connectivity
    {
        return $this->resolve('connectivity');
    }

    public function deviceInfo(): DeviceInfoProvider
    {
        return $this->resolve('device_info');
    }

    public function integrity(): DeviceIntegrity
    {
        return $this->resolve('integrity');
    }

    /**
     * Resolve (once) the driver serving a capability.
     */
    public function resolve(string $capability): CapabilityDriver
    {
        if (isset($this->resolved[$capability])) {
            return $this->resolved[$capability];
        }

        $contract = self::CONTRACTS[$capability] ?? throw new InvalidArgumentException("Unknown capability [{$capability}].");
        $config = (array) config("klick-native.capabilities.{$capability}", []);
        $candidates = (array) ($config['candidates'] ?? []);
        $driver = (string) ($config['driver'] ?? 'auto');

        $class = $driver === 'auto'
            ? collect($candidates)->first(fn (string $class) => $class::isSupported())
            : collect([...$candidates, self::FAKES[$capability]])->first(fn (string $class) => $class::name() === $driver || $class === $driver);

        if ($class === null) {
            throw new InvalidArgumentException("No driver available for capability [{$capability}] (driver: {$driver}).");
        }

        $instance = $this->container->make($class);

        if (! $instance instanceof $contract) {
            throw new InvalidArgumentException(sprintf('Driver [%s] must implement %s.', $class, $contract));
        }

        return $this->resolved[$capability] = $instance;
    }

    /**
     * Force a driver instance for a capability.
     */
    public function swap(string $capability, CapabilityDriver $driver): CapabilityDriver
    {
        $contract = self::CONTRACTS[$capability] ?? throw new InvalidArgumentException("Unknown capability [{$capability}].");

        if (! $driver instanceof $contract) {
            throw new InvalidArgumentException(sprintf('Driver [%s] must implement %s.', $driver::class, $contract));
        }

        return $this->resolved[$capability] = $driver;
    }

    /**
     * Swap every capability for its in-memory fake.
     */
    public function fake(): static
    {
        foreach (self::FAKES as $capability => $class) {
            $this->swap($capability, $this->container->make($class));
        }

        return $this;
    }

    /**
     * Forget resolved drivers (re-evaluates "auto" on next use).
     */
    public function forget(): void
    {
        $this->resolved = [];
    }

    /**
     * Driver serving each capability and whether it is degraded.
     *
     * @return array<string, CapabilityStatus>
     */
    public function status(): array
    {
        $status = [];

        foreach (array_keys(self::CONTRACTS) as $capability) {
            $driver = $this->resolve($capability);
            $status[$capability] = new CapabilityStatus($capability, $driver::name(), $driver->degradedReason());
        }

        return $status;
    }
}
