<?php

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
                    ->required()
                    ->maxLength(255),
                TextInput::make('webhook_secret')
                    ->required()
                    ->maxLength(255),
                TextInput::make('id')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('private_key')
                    ->required()
                    ->maxLength(65535)
                    ->helperText('The private key should be in PEM format.'),
                TextInput::make('metadata.enabled_domain')
                    ->label('Enabled Domain')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Single domain where this app is visible (example: app.example.com).'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('id')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_id')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('installs_count')
                    ->label('Installations')
                    ->counts('installs')
                    ->sortable(),
                IconColumn::make('visible_on_current_domain')
                    ->label('Visible on Current Domain')
                    ->getStateUsing(fn (GithubAppModel $record) => $record->isVisibleOnCurrentDomain())
                    ->boolean()
                    ->sortable(false),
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
                    ->url(fn (GithubAppModel $record) => GithubApp::getAuthorizationUrl($record->id))
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (GithubAppModel $record): bool => $record->isVisibleOnCurrentDomain())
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
