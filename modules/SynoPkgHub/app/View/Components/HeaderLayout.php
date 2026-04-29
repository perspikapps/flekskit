<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class HeaderLayout extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct()
    {
    }

    /**
     * Get the view/contents that represent the component.
     */
    public function render(): View|string
    {
        return view('synopkghub::layouts.header');
    }
}
