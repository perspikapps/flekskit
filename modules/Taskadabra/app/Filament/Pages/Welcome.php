<?php

declare(strict_types=1);

namespace Modules\Taskadabra\Filament\Pages;

use Filament\Pages\SimplePage;

class Welcome extends SimplePage
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'taskadabra::filament.pages.welcome';

    protected static string $layout = 'filament-panels::components.layout.base';
}
