<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\RedirectResponse;
use Perspikapps\KlickNative\Actions\SignOutThisDevice;

class SignOutController
{
    public function __invoke(SignOutThisDevice $signOut): RedirectResponse
    {
        $signOut->handle();

        return redirect()->route('klick-native.enroll');
    }
}
