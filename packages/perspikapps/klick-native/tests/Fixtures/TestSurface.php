<?php

namespace Perspikapps\KlickNative\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\KlickNative\Enums\Capability;
use Perspikapps\KlickNative\Support\NativeTab;
use Perspikapps\KlickNative\Support\OnboardingStep;
use Perspikapps\KlickNative\Surfaces\AbstractMobileSurface;

/**
 * Surface registered by the kit's own tests.
 */
class TestSurface extends AbstractMobileSurface
{
    /** @var list<OnboardingStep> */
    public array $steps = [];

    /** @var list<string> */
    public array $abilities = ['native:test'];

    /** @var list<int|null> team ids granted access, null = every team */
    public ?array $teams = null;

    public function id(): string
    {
        return 'test';
    }

    public function homeRoute(): string
    {
        return 'klick-native.diagnostics';
    }

    public function tabs(): array
    {
        return [NativeTab::webview('sync', 'Sync', 'arrow-path', 'klick-native.sync')];
    }

    public function optionalCapabilities(): array
    {
        return [Capability::LocationBackground];
    }

    public function abilitiesFor(Authenticatable|Model $subject, ?Model $team): array
    {
        if ($this->teams !== null && ! in_array($team?->getKey(), $this->teams, true)) {
            return [];
        }

        return $this->abilities;
    }

    public function onboardingSteps(): array
    {
        return $this->steps;
    }
}
