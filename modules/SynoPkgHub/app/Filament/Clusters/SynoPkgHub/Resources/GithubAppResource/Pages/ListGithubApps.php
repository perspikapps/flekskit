<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource;

class ListGithubApps extends ListRecords
{
    protected static string $resource = GithubAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
