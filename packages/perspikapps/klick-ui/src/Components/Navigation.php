<?php

/**
 * Navigation component for Klick UI package.
 *
 * @used-by SynoPkgHub
 *
 * @description Provides a responsive navigation bar for use in modular applications.
 */

namespace KlickUi\Components;

use Illuminate\View\Component;

class Navigation extends BaseComponent
{
    /**
     * Render the navigation component view.
     *
     * @return \Illuminate\Contracts\View\View|string
     */
    public function render()
    {
        return view('klick::components.navigation');
    }
}
