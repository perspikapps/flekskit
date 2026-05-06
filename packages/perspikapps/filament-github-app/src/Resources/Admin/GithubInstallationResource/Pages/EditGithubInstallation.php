<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource;
use Perspikapps\LaravelGithubApp\Events\GithubRepositorySyncRequested;

class EditGithubInstallation extends EditRecord
{
    protected static string $resource = GithubInstallationResource::class;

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
