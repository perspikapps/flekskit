<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

/**
 * Embeds PackageResource's own table (columns, Trigger Import action) into
 * the workflow wizard's "Packages" step, without its page chrome.
 */
class PackagesBrowserWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return PackageResource::table($table)
            ->query(PackageResource::getEloquentQuery());
    }
}
