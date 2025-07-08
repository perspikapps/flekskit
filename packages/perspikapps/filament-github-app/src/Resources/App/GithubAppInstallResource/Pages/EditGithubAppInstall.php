<?php

namespace Perspikapps\FilamentGithubApp\Resources\App\GithubAppInstallResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\App\GithubAppInstallResource;

class EditGithubAppInstall extends EditRecord
{
    protected static string $resource = GithubAppInstallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
