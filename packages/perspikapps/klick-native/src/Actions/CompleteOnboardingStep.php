<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Enums\Capability;
use Perspikapps\KlickNative\Models\KvEntry;
use Perspikapps\KlickNative\Support\OnboardingStep;

/**
 * Mark an onboarding step as seen and request its capability, if any.
 */
class CompleteOnboardingStep
{
    public function __construct(protected CapabilityManager $capabilities) {}

    public function handle(string $surface, OnboardingStep $step): void
    {
        match ($step->capability) {
            Capability::LocationForeground, Capability::LocationBackground => $this->capabilities->location()->requestPermission(),
            Capability::Push => $this->capabilities->push()->requestPermission(),
            default => null,
        };

        $done = (array) (KvEntry::read("klick-native.onboarding.{$surface}") ?? []);
        $done[] = $step->key;

        KvEntry::write("klick-native.onboarding.{$surface}", array_values(array_unique($done)));
    }

    /**
     * First step of the surface not completed yet.
     *
     * @param  list<OnboardingStep>  $steps
     */
    public static function pending(string $surface, array $steps): ?OnboardingStep
    {
        $done = (array) (KvEntry::read("klick-native.onboarding.{$surface}") ?? []);

        foreach ($steps as $step) {
            if (! in_array($step->key, $done, true)) {
                return $step;
            }
        }

        return null;
    }
}
