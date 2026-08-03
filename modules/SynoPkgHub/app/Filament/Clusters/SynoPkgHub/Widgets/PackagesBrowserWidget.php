<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

/**
 * Embeds PackageResource's own table (columns, Trigger Import action) into
 * the SynoPkgHub wizard's "Packages" step, without its page chrome.
 *
 * Optionally scoped to a single repository via the repositoryId mount
 * parameter, so the wizard can show only the packages that resulted from
 * the repository currently being configured.
 */
class PackagesBrowserWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public ?int $repositoryId = null;

    public function table(Table $table): Table
    {
        return PackageResource::table($table)
            ->query(
                PackageResource::getEloquentQuery()
                    ->when($this->repositoryId, fn ($query) => $query->where('github_repository_id', $this->repositoryId))
            );
    }
}
