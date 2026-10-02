<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\Biometrics;

class FakeBiometrics implements Biometrics
{
    public bool $available = true;

    /** @var list<string> */
    public array $prompts = [];

    public static function name(): string
    {
        return 'fake';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function prompt(?string $id = null): ?string
    {
        return $this->prompts[] = $id ?? 'fake-biometric-'.count($this->prompts);
    }
}
