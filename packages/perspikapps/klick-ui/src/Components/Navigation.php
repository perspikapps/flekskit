<?php

declare(strict_types=1);

/**
 * Navigation component for Klick UI package.
 *
 * @used-by SynoPkgHub
 *
 * @description Provides a responsive navigation bar for use in modular applications.
 */

namespace KlickUi\Components;

use Illuminate\Contracts\View\View;

class Navigation extends BaseComponent
{
    /**
     * Render the navigation component view.
     */
    public function render(): View|string
    {
        return view('klick::components.navigation');
    }
}
