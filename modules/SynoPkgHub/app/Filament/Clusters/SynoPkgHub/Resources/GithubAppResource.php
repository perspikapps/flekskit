<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource\Pages;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

class GithubAppResource extends Resource
{
    protected static ?string $model = GithubAppModel::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $cluster = SynoPkgHub::class;

    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    /* model:

    'client_id',
        'client_secret',
        'webhook_secret',
        'app_id',
        'private_key',
        'is_active',
        'metadata',
        */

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
            ])
            ->filters([
                //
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
                //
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->orWhere('tenant_id', null);
    }
}
