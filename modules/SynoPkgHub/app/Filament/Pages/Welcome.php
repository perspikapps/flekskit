<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Filament\Pages;

use Filament\Pages\SimplePage;

class Welcome extends SimplePage
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'synopkghub::filament.pages.welcome';

    // This layout is used to ensure that the page uses the same layout as the rest of the application.
    // Do not change this. Reference a specific layout in the above view file if needed.
    protected static string $layout = 'filament-panels::components.layout.base';
}
