<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;

/**
 * App entry point: open the home screen of the (first) surface.
 */
class ShellController
{
    public function __invoke(SurfaceRegistry $surfaces): RedirectResponse|View
    {
        $home = $surfaces->all()->first()?->homeRoute();

        if ($surfaces->all()->count() === 1 && $home !== null && Route::has($home)) {
            return redirect()->route($home);
        }

        return view('klick-native::screens.shell', ['surfaces' => $surfaces->all()]);
    }
}
