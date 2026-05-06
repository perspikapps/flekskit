<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;
use Perspikapps\LaravelGithubApp\Events\GithubInstallationSyncRequested;

class EditGithubTarget extends EditRecord
{
    protected static string $resource = GithubTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function afterSave(): void
    {
        GithubInstallationSyncRequested::dispatch($this->record);
    }
}
