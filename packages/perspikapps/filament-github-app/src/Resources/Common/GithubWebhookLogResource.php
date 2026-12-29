<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Perspikapps\LaravelGithubApp\Events\GithubAppEvent;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

/**
 * Shared GitHub Webhook Log resource definition.
 */
abstract class GithubWebhookLogResource extends Resource
{
    protected static ?string $model = GithubWebhookLog::class;

    protected static ?string $modelLabel = 'GitHub Webhook Event';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell';

    protected static ?string $navigationLabel = 'Webhook Events';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'github-webhook-events';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total webhook log count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('payload')
                    ->rows(20)
                    ->disabled()
                    ->columnSpanFull()
                    ->afterStateHydrated(function ($component, $state): void {
                        $component->state(
                            is_array($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                                : $state
                        );
                    }),
            ]);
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
                TextColumn::make('action')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('target_id')
                    ->label('Target ID')
                    ->placeholder('N/A')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_type')
                    ->options(array_combine(
                        GithubAppEvent::KNOWN_EVENT_TYPES,
                        array_map('ucwords', str_replace('_', ' ', GithubAppEvent::KNOWN_EVENT_TYPES))
                    )),
            ])
            ->recordActions([
                ViewAction::make(),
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
     * Resolve the URL to the GithubAppInstallationResource record for the given log entry.
     */
    protected static function getInstallationUrl(GithubWebhookLog $record): ?string
    {
        if (! $record->installation_id) {
            return null;
        }

        try {
            return GithubAppInstallationResource::getUrl('view', ['record' => $record->installation_id]);
        } catch (\Throwable) {
            return null;
        }
    }
}
