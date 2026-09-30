<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Perspikapps\KlickNative\Actions\EnrollThisDevice;
use Perspikapps\KlickNative\Actions\SignInThisDevice;
use Perspikapps\KlickNative\Client\DeviceCredentials;
use Perspikapps\KlickNative\Client\Exceptions\OfflineException;

/**
 * Pair the phone: scan/type an enrollment code, or sign in as a team member.
 */
class EnrollmentController
{
    public function show(Request $request, DeviceCredentials $credentials): View|RedirectResponse
    {
        if ($credentials->exists()) {
            return redirect()->route('klick-native.home');
        }

        return view('klick-native::screens.enroll', [
            'code' => $request->query('c'),
            'step' => session('klick-native.sign_in', ['step' => 'credentials']),
        ]);
    }

    public function code(Request $request, EnrollThisDevice $enroll): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:32']]);

        return $this->attempt(fn () => $enroll->handle($request->string('code')));
    }

    public function signIn(Request $request, SignInThisDevice $signIn): RedirectResponse
    {
        $pending = session('klick-native.sign_in', ['step' => 'credentials']);

        $input = match ($pending['step']) {
            'two_factor' => ['challenge_id' => $pending['challenge_id'], ...$request->validate([
                'code' => ['nullable', 'required_without:recovery_code', 'string', 'max:10'],
                'recovery_code' => ['nullable', 'string', 'max:64'],
            ])],
            'team' => [...decrypt($pending['input']), ...$request->validate(['team_id' => ['required', 'integer']])],
            default => $request->validate([
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'max:255'],
            ]),
        };

        return $this->attempt(function () use ($signIn, $input) {
            $next = $signIn->handle($input);

            if ($next['step'] === 'done') {
                session()->forget('klick-native.sign_in');

                return;
            }

            // Keep what the next step needs; the credentials survive (encrypted) only until a team is picked.
            session()->put('klick-native.sign_in', [...$next, 'input' => $next['step'] === 'team' ? encrypt($input) : null]);
        }, stay: fn () => session('klick-native.sign_in') !== null);
    }

    public function restart(): RedirectResponse
    {
        session()->forget('klick-native.sign_in');

        return redirect()->route('klick-native.enroll');
    }

    protected function attempt(callable $action, ?callable $stay = null): RedirectResponse
    {
        try {
            $action();
        } catch (OfflineException) {
            return back()->withInput()->withErrors(['code' => __('No connection. Check your network and try again.')]);
        }

        if ($stay !== null && $stay()) {
            return redirect()->route('klick-native.enroll');
        }

        return redirect()->route('klick-native.pin');
    }
}
