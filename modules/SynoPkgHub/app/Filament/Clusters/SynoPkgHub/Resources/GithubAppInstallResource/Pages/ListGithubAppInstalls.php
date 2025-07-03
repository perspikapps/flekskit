<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppInstallResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppInstallResource;

class ListGithubAppInstalls extends ListRecords
{
    protected static string $resource = GithubAppInstallResource::class;

    protected $listeners = ['refreshPage' => '$refresh'];

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
