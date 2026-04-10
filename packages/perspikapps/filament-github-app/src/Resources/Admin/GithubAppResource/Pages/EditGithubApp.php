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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['client_secret'] = null;
        $data['webhook_secret'] = null;
        $data['private_key'] = null;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Only mark as overwritten when the app was previously synced from config.
        // Manually-created apps (null status) keep that status when saved via this edit form.
        if ($this->record->sync_status === SyncStatus::Synced) {
            $data['sync_status'] = SyncStatus::Overwritten->value;
        } else {
            // Preserve the current status (null for manually-created, Overwritten stays Overwritten)
            unset($data['sync_status']);
        }

        // Remove fields left blank so the model retains the existing encrypted values
        foreach (['client_secret', 'webhook_secret', 'private_key'] as $field) {
            if (blank($data[$field] ?? null)) {
                unset($data[$field]);
            }
        }

        return $data;
    }
}
