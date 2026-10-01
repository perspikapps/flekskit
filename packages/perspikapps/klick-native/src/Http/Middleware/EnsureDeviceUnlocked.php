<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Perspikapps\KlickNative\Actions\CompleteOnboardingStep;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\DeviceCredentials;
use Perspikapps\KlickNative\Support\DeviceSession;
use Perspikapps\KlickNative\Surface;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mobile surface gate for module screens: the phone must be paired, have
 * a PIN, be unlocked (idle timeout applies) and have completed onboarding.
 * "klick-native.unlocked:skip-onboarding" omits the last check (the
 * onboarding screens themselves). No-op on the server surface.
 */
class EnsureDeviceUnlocked
{
    public function __construct(
        protected DeviceCredentials $credentials,
        protected DeviceSession $session,
        protected CapabilityManager $capabilities,
        protected SurfaceRegistry $surfaces,
    ) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        if (Surface::isServer()) {
            return $next($request);
        }

        if (! $this->credentials->exists()) {
            return redirect()->route('klick-native.enroll');
        }

        if ($this->capabilities->secureStore()->get('klick-native.pin_hash') === null) {
            return redirect()->route('klick-native.pin');
        }

        if (! $this->session->isUnlocked()) {
            $this->session->lock();

            return redirect()->guest(route('klick-native.unlock'));
        }

        foreach ($mode === 'skip-onboarding' ? [] : $this->surfaces->all() as $id => $surface) {
            $step = CompleteOnboardingStep::pending($id, $surface->onboardingSteps());

            if ($step !== null) {
                return redirect()->route('klick-native.onboarding', ['surface' => $id, 'step' => $step->key]);
            }
        }

        $this->session->touch();

        return $next($request);
    }
}
