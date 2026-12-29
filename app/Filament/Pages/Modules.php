<?php

namespace App\Filament\Pages;

use App\Actions\ListModules;
use Filament\Pages\SimplePage;

/**
 * Public page, identical on every host, listing the modules enabled there.
 */
class Modules extends SimplePage
{
    protected static ?string $title = 'Modules';

    protected string $view = 'filament.pages.modules';

    // Same bare layout as the modules' own welcome pages.
    protected static string $layout = 'filament-panels::components.layout.base';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['modules' => app(ListModules::class)->handle()];
    }
}
