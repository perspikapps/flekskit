<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

/**
 * Shared GitHub Webhook Log resource definition.
 */
abstract class GithubWebhookLogResource extends Resource
{
    protected static ?string $model = GithubWebhookLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell';

    protected static ?string $navigationLabel = 'Webhook Events';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-webhook-events';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total webhook log count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('app.name')
                    ->label('App')
                    ->sortable()
                    ->url(fn (GithubWebhookLog $record): ?string => static::getAppUrl($record)),
                TextColumn::make('installation.id')
                    ->label('Installation')
                    ->placeholder('N/A')
                    ->sortable()
                    ->url(fn (GithubWebhookLog $record): ?string => static::getInstallationUrl($record)),
                TextColumn::make('event_type')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('repository.full_name')
                    ->label('Repository')
                    ->placeholder('N/A')
                    ->sortable()
                    ->searchable(),
                IconColumn::make('is_blocked')
                    ->label('Blocked')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_type')
                    ->options([
                        'push' => 'Push',
                        'pull_request' => 'Pull Request',
                        'issues' => 'Issues',
                        'installation' => 'Installation',
                        'release' => 'Release',
                    ]),
                TernaryFilter::make('is_blocked')
                    ->label('Blocked')
                    ->placeholder('All')
                    ->trueLabel('Blocked')
                    ->falseLabel('Not Blocked'),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    /**
     * Resolve the URL to the GithubApp resource record for the given log entry.
     */
    protected static function getAppUrl(GithubWebhookLog $record): ?string
    {
        if (! $record->app_id) {
            return null;
        }

        try {
            return GithubAppResource::getUrl('edit', ['record' => $record->app_id]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve the URL to the GithubAppInstall resource record for the given log entry.
     */
    protected static function getInstallationUrl(GithubWebhookLog $record): ?string
    {
        if (! $record->installation_id) {
            return null;
        }

        try {
            return GithubAppInstallResource::getUrl('view', ['record' => $record->installation_id]);
        } catch (\Throwable) {
            return null;
        }
    }
}
