<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Perspikapps\KlickNative\Actions\CompleteOnboardingStep;
use Perspikapps\KlickNative\Contracts\MobileSurface;
use Perspikapps\KlickNative\Support\OnboardingStep;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;

/**
 * Consent and permission-rationale screens declared by surfaces.
 */
class OnboardingController
{
    public function show(string $surface, string $step, SurfaceRegistry $surfaces): View
    {
        [$mobileSurface, $current, $steps] = $this->resolve($surface, $step, $surfaces);

        return view('klick-native::screens.onboarding', [
            'surface' => $mobileSurface,
            'step' => $current,
            'position' => array_search($current, $steps, true) + 1,
            'total' => count($steps),
        ]);
    }

    public function complete(string $surface, string $step, SurfaceRegistry $surfaces, CompleteOnboardingStep $complete): RedirectResponse
    {
        [, $current] = $this->resolve($surface, $step, $surfaces);

        $complete->handle($surface, $current);

        return redirect()->route('klick-native.home');
    }

    /**
     * @return array{0: MobileSurface, 1: OnboardingStep, 2: list<OnboardingStep>}
     */
    protected function resolve(string $surface, string $step, SurfaceRegistry $surfaces): array
    {
        $mobileSurface = $surfaces->find($surface) ?? abort(404);
        $steps = $mobileSurface->onboardingSteps();
        $current = collect($steps)->first(fn (OnboardingStep $s) => $s->key === $step) ?? abort(404);

        return [$mobileSurface, $current, $steps];
    }
}
