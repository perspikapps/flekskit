<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;

class ViewPackageGitRepository extends ViewRecord
{
    protected static string $resource = PackageGitRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncReleases')
                ->label('Sync Releases')
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->visible(fn () => Filament::getTenant()?->user_id === Auth::id())
                ->action(fn () => PackageGitRepositoryResource::syncRepositoryReleases($this->record)),
            EditAction::make(),
        ];
    }
}
