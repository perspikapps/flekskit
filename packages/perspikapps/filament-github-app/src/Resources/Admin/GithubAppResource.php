<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\CreateGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppConfig;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

/**
 * GitHub App Resource for Admin Panel
 *
 * This resource is tenant-agnostic and only accessible by global administrators.
 * It provides full CRUD operations for managing GitHub Apps across all tenants.
 */
class GithubAppResource extends CommonGithubAppResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                EditAction::make(),
                Action::make('resetSync')
                    ->label('Reset Sync')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Reset sync status')
                    ->modalDescription('This will restore the sync status to "Synced" and re-apply the config file values to this record.')
                    ->visible(static fn (GithubAppModel $record): bool => $record->sync_status === SyncStatus::Overwritten)
                    ->action(static function (GithubAppModel $record): void {
                        $record->update(['sync_status' => SyncStatus::Synced]);
                        (new SyncGithubAppConfig())->handle(force: true);
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('installs');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
            'create' => CreateGithubApp::route('/create'),
            'edit' => EditGithubApp::route('/{record}/edit'),
        ];
    }

    public static function canAccess(): bool
    {
        return true;
    }
}
