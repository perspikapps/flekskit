<?php

namespace Perspikapps\FilamentGithubApp\Resources\App\GithubAppInstallResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\App\GithubAppInstallResource;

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
