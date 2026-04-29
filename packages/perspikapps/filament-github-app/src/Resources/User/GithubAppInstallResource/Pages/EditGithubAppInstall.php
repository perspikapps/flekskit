<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource;

class EditGithubAppInstall extends EditRecord
{
    protected static string $resource = GithubAppInstallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
