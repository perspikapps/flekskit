<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

class ListGithubApps extends ListRecords
{
    protected static string $resource = GithubAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
