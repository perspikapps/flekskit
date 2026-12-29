<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;

class EditGithubApp extends EditRecord
{
    protected static string $resource = GithubAppResource::class;

    public function getHeading(): string
    {
        $id = $this->record?->id;

        return $id ? "Edit App · #{$id}" : 'Edit App';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * After a successful save, return to the apps listing.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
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
        $data['sync_status'] = SyncStatus::ActiveManual->value;

        // Remove fields left blank so the model retains the existing encrypted values
        foreach (['client_secret', 'webhook_secret', 'private_key'] as $field) {
            if (blank($data[$field] ?? null)) {
                unset($data[$field]);
            }
        }

        return $data;
    }
}
