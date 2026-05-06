<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

/**
 * GitHub App resource for the user panel.
 *
 * Shows all available GitHub Apps with a "Connect" button per app that starts
 * the OAuth authorisation flow for the current team (tenant).
 */
class GithubAppResource extends CommonGithubAppResource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('installations');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->url(fn (GithubAppModel $record): ?string => $record->slug
                        ? 'https://github.com/apps/'.rawurlencode($record->slug)
                        : null)
                    ->openUrlInNewTab(),
                TextColumn::make('slug')
                    ->label('App Slug')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('installations_count')
                    ->label('Installations')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('connect')
                    ->label(fn (GithubAppModel $record): string => 'Connect '.$record->name)
                    ->url(fn (GithubAppModel $record) => GithubApp::getAuthorizationUrl($record->id))
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-link')
                    ->color('primary'),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
        ];
    }
}
