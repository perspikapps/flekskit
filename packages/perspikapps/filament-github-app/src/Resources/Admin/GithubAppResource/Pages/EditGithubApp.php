<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;

class EditGithubApp extends EditRecord
{
    protected static string $resource = GithubAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['sync_status'] = SyncStatus::Overwritten->value;

        return $data;
    }
}
