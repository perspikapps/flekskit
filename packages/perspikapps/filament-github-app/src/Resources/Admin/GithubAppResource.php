<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;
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

    protected static ?string $navigationIcon = 'heroicon-o-square-2-stack';

    protected static ?string $navigationLabel = 'GitHub Apps';

    protected static ?string $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-apps';

    protected static bool $isScopedToTenant = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('id')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('client_id')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('installs_count')
                    ->label('Installations')
                    ->counts('installs')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('authorize')
                    ->url(fn (GithubAppModel $record) => GithubApp::getAuthorizationUrl($record->id))
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->label('Authorize'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListGithubApps::route('/'),
            'create' => Pages\CreateGithubApp::route('/create'),
            'edit' => Pages\EditGithubApp::route('/{record}/edit'),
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
