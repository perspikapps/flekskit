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
                    ->sortable(),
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
}
