<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

/**
 * Shared GitHub App resource definition.
 */
abstract class GithubAppResource extends Resource
{
    protected static ?string $model = GithubAppModel::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-square-2-stack';

    protected static ?string $navigationLabel = 'GitHub Apps';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-apps';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total GitHub Apps count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->autofocus()->required(),
                TextInput::make('client_id')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('client_secret')
                    ->password()
                    ->revealable()
                    ->required(static fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(static fn (?string $state): bool => filled($state))
                    ->afterStateHydrated(static fn (TextInput $component, mixed $record) => $record ? $component->state(null) : null)
                    ->maxLength(255)
                    ->placeholder(static fn (string $operation): string => $operation === 'edit' ? '(leave blank to keep existing)' : ''),
                TextInput::make('webhook_secret')
                    ->password()
                    ->revealable()
                    ->required(static fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(static fn (?string $state): bool => filled($state))
                    ->afterStateHydrated(static fn (TextInput $component, mixed $record) => $record ? $component->state(null) : null)
                    ->maxLength(255)
                    ->placeholder(static fn (string $operation): string => $operation === 'edit' ? '(leave blank to keep existing)' : ''),
                TextInput::make('id')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('private_key')
                    ->password()
                    ->revealable()
                    ->required(static fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(static fn (?string $state): bool => filled($state))
                    ->afterStateHydrated(static fn (TextInput $component, mixed $record) => $record ? $component->state(null) : null)
                    ->maxLength(65535)
                    ->placeholder(static fn (string $operation): string => $operation === 'edit' ? '(leave blank to keep existing)' : '')
                    ->helperText('The private key should be in PEM format.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_id')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sync_status')
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('installs_count')
                    ->label('Installations')
                    ->counts('installs')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('authorize')
                    ->url(static fn (GithubAppModel $record) => GithubApp::getAuthorizationUrl($record->id))
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->label('Authorize'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }
}
