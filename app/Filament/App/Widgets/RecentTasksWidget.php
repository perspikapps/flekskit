<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use Filament\Widgets\Widget;

/**
 * Recent Tasks Widget - DISABLED
 *
 * This widget has been disabled and removed from the dashboard.
 *
 * @deprecated This widget has been removed
 */
class RecentTasksWidget extends Widget
{
    protected string $view = 'filament.widgets.disabled';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return false; // Always hidden
    }
}
