<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;

class EditGithubApp extends EditRecord
{
    protected static string $resource = GithubAppResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($message = session('success')) {
            Notification::make()->title($message)->success()->send();
        }
    }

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

    /**
     * Append a "Save & Create Visibility" button to the form footer.
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getSaveAndCreateVisibilityFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function getSaveAndCreateVisibilityFormAction(): Action
    {
        return Action::make('saveAndCreateVisibility')
            ->label('Save & Create Visibility')
            ->color('info')
            ->icon('heroicon-o-eye')
            ->action('saveAndCreateVisibility');
    }

    /**
     * Save the current record, then redirect to the visibility create page
     * with the app ID pre-selected.
     */
    public function saveAndCreateVisibility(): void
    {
        $this->save(shouldRedirect: false);

        $url = GithubAppVisibilityResource::getUrl('create')
            .'?github_app_id='.$this->record->id;

        $this->redirect($url);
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
