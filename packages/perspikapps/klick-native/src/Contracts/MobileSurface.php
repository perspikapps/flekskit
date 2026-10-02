<?php

namespace Perspikapps\KlickNative\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\KlickNative\Enums\Capability;
use Perspikapps\KlickNative\Support\NativeTab;
use Perspikapps\KlickNative\Support\OnboardingStep;

/**
 * What a module ships to phones. Declared in module.json under
 * "surfaces.mobile.class"; see docs/MODULE_GUIDE.md.
 */
interface MobileSurface
{
    /**
     * Stable identifier (usually the lowercase module name).
     */
    public function id(): string;

    /**
     * Name shown in the app shell (translation key or text).
     */
    public function label(): string;

    /**
     * Route name of the first screen after unlock.
     */
    public function homeRoute(): string;

    /**
     * Tabs contributed to the app shell.
     *
     * @return list<NativeTab>
     */
    public function tabs(): array;

    /**
     * Capabilities the surface cannot work without.
     *
     * @return list<Capability>
     */
    public function requiredCapabilities(): array;

    /**
     * Capabilities the surface uses when available.
     *
     * @return list<Capability>
     */
    public function optionalCapabilities(): array;

    /**
     * Sanctum abilities a device of this subject gets for this team.
     * An empty list means the surface is not available to the subject.
     *
     * @return list<string>
     */
    public function abilitiesFor(Authenticatable|Model $subject, ?Model $team): array;

    /**
     * Consent and permission-rationale screens shown before first use.
     *
     * @return list<OnboardingStep>
     */
    public function onboardingSteps(): array;

    /**
     * Extra paths (relative to the repo root, globs allowed) kept in the bundle.
     *
     * @return list<string>
     */
    public function bundleIncludes(): array;

    /**
     * Extra paths (relative to the repo root, globs allowed) stripped from the bundle.
     *
     * @return list<string>
     */
    public function bundleExcludes(): array;
}
