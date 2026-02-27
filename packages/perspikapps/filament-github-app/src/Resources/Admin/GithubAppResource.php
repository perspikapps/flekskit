<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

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
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\CreateGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

/**
 * GitHub App Resource for Admin Panel
 *
 * This resource is tenant-agnostic and only accessible by global administrators.
 * It provides full CRUD operations for managing GitHub Apps across all tenants.
 */
class GithubAppResource extends Resource
{
    protected static ?string $model = GithubAppModel::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-square-2-stack';

    protected static ?string $navigationLabel = 'GitHub Apps';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-apps';

    protected static bool $isScopedToTenant = false;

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
                TextInput::make('metadata')
                    ->nullable()
                    ->maxLength(65535)
                    ->helperText('Optional metadata in JSON format.'),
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
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
            'create' => CreateGithubApp::route('/create'),
            'edit' => EditGithubApp::route('/{record}/edit'),
        ];
    }

    /**
     * Only global admin can access this resource
     */
    public static function canAccess(): bool
    {
        return true;
    }
}
