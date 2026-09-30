<?php

namespace Perspikapps\KlickNative\Surfaces;

use Perspikapps\KlickNative\Contracts\MobileSurface;
use Perspikapps\KlickNative\Enums\Capability;

/**
 * Sensible defaults: no tabs, secure storage required, no onboarding,
 * nothing extra to keep or strip.
 */
abstract class AbstractMobileSurface implements MobileSurface
{
    public function label(): string
    {
        return ucfirst($this->id());
    }

    public function tabs(): array
    {
        return [];
    }

    public function requiredCapabilities(): array
    {
        return [Capability::SecureStore];
    }

    public function optionalCapabilities(): array
    {
        return [];
    }

    public function onboardingSteps(): array
    {
        return [];
    }

    public function bundleIncludes(): array
    {
        return [];
    }

    public function bundleExcludes(): array
    {
        return [];
    }
}
