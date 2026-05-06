<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Events\AppInstallationSyncRequested;

class EditGithubApp extends EditRecord
{
    protected static string $resource = GithubAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['client_secret'] = null;
        $data['webhook_secret'] = null;
        $data['private_key'] = null;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['sync_status'] = SyncStatus::Overwritten->value;

        // Remove fields left blank so the model retains the existing encrypted values
        foreach (['client_secret', 'webhook_secret', 'private_key'] as $field) {
            if (blank($data[$field] ?? null)) {
                unset($data[$field]);
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        AppInstallationSyncRequested::dispatch($this->record);
    }
}
