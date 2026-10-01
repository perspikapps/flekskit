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
    public function show(string $surface, string $step, SurfaceRegistry $surfaces): View|RedirectResponse
    {
        [$mobileSurface, $current, $steps] = $this->resolve($surface, $step, $surfaces);

        if ($redirect = $this->unlessPending($surface, $current, $steps)) {
            return $redirect;
        }

        return view('klick-native::screens.onboarding', [
            'surface' => $mobileSurface,
            'step' => $current,
            'position' => array_search($current, $steps, true) + 1,
            'total' => count($steps),
        ]);
    }

    public function complete(string $surface, string $step, SurfaceRegistry $surfaces, CompleteOnboardingStep $complete): RedirectResponse
    {
        [, $current, $steps] = $this->resolve($surface, $step, $surfaces);

        if ($redirect = $this->unlessPending($surface, $current, $steps)) {
            return $redirect;
        }

        $complete->handle($surface, $current);

        return redirect()->route('klick-native.home');
    }

    /**
     * Steps are taken strictly in order: anything but the pending step sends
     * the user to it (or home when onboarding is done), so later screens
     * cannot be used to skip consent.
     *
     * @param  list<OnboardingStep>  $steps
     */
    protected function unlessPending(string $surface, OnboardingStep $requested, array $steps): ?RedirectResponse
    {
        $pending = CompleteOnboardingStep::pending($surface, $steps);

        if ($pending?->key === $requested->key) {
            return null;
        }

        return $pending === null
            ? redirect()->route('klick-native.home')
            : redirect()->route('klick-native.onboarding', ['surface' => $surface, 'step' => $pending->key]);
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
