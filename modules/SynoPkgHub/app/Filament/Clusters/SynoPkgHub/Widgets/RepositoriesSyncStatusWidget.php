<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;

/**
 * Embeds PackageGitRepositoryResource's own table (columns, Sync Now action)
 * into the workflow wizard's "Sync Status" step, without its page chrome.
 */
class RepositoriesSyncStatusWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return PackageGitRepositoryResource::table($table)
            ->query(PackageGitRepositoryResource::getEloquentQuery());
    }
}
