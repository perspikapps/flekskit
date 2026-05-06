<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource;
use Perspikapps\LaravelGithubApp\Events\GithubRepositorySyncRequested;

class EditGithubAppInstall extends EditRecord
{
    protected static string $resource = GithubAppInstallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        GithubRepositorySyncRequested::dispatch($this->record);
    }
}
