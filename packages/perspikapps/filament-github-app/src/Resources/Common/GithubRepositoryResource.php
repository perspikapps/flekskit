<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Shared GitHub Repository resource definition.
 */
abstract class GithubRepositoryResource extends Resource
{
    protected static ?string $model = GithubRepository::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket';

    protected static ?string $navigationLabel = 'Repositories';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'github-repositories';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total GitHub Repositories count.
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
                TextColumn::make('full_name')
                    ->label('Repository')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => $record->url ?: ($record->full_name ? 'https://github.com/'.rawurlencode($record->full_name) : null))
                    ->openUrlInNewTab(),
                TextColumn::make('installation.id')
                    ->label('Installation')
                    ->placeholder('N/A')
                    ->sortable()
                    ->url(fn ($record): ?string => static::getInstallationUrl($record)),
                TextColumn::make('app.name')
                    ->label('App')
                    ->sortable(),
                TextColumn::make('description')
                    ->limit(50)
                    ->placeholder('N/A'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    /**
     * Resolve the URL to the GithubAppInstall resource record for the given repository.
     */
    protected static function getInstallationUrl($record): ?string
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
