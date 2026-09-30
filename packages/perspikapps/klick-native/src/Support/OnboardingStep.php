<?php

namespace Perspikapps\KlickNative\Support;

use Perspikapps\KlickNative\Enums\Capability;

/**
 * A screen of a surface's onboarding (consent, permission rationale, ...).
 *
 * `view` is rendered inside the kit's onboarding layout; `capability`, when
 * set, is requested by the "Continue" button of that step.
 */
final readonly class OnboardingStep
{
    public function __construct(
        public string $key,
        public string $title,
        public string $view,
        public ?Capability $capability = null,
        public bool $required = true,
    ) {}
}
