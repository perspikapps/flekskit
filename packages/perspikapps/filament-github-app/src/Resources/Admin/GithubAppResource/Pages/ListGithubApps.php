<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

class ListGithubApps extends ListRecords
{
    protected static string $resource = GithubAppResource::class;

    public function mount(): void
    {
        parent::mount();

        if ($message = session('success')) {
            Notification::make()->title($message)->success()->send();
        }

        if ($message = session('danger')) {
            Notification::make()->title($message)->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createGithubApp')
                ->label('Create GitHub App')
                ->icon('heroicon-o-sparkles')
                ->color('success')
                ->tooltip('Automatically create a new GitHub App via GitHub\'s manifest flow — no manual copy/paste required.')
                ->form([
                    TextInput::make('name')
                        ->label('App Name')
                        ->helperText('The name GitHub will register the App under. Must be unique across GitHub.')
                        ->required()
                        ->maxLength(34)
                        ->default(config('app.name')),
                    TextInput::make('organization')
                        ->label('Organization')
                        ->helperText('Leave empty to create the App under your personal GitHub account.')
                        ->placeholder('Personal account when empty')
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    $this->redirect(route('github-app.manifest.new', [
                        'name' => $data['name'],
                        'organization' => $data['organization'] ?? null,
                    ]));
                }),
            Action::make('registerApp')
                ->label('Register App')
                ->icon('heroicon-o-plus')
                ->form([
                    TextInput::make('app_id')
                        ->label('GitHub App ID')
                        ->helperText('The numeric App ID assigned by GitHub (found in your GitHub App settings).')
                        ->required()
                        ->integer()
                        ->minValue(1)
                        ->unique(
                            table: fn () => (new GithubAppModel)->getTable(),
                            column: 'id',
                        ),
                ])
                ->action(function (array $data): void {
                    $app = GithubAppModel::create([
                        'id' => (int) $data['app_id'],
                        'sync_status' => SyncStatus::InactivePending,
                        'visibility' => 'private',
                    ]);

                    $this->redirect(GithubAppResource::getUrl('edit', ['record' => $app]));
                }),
        ];
    }
}
