<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppInstallResource\Pages;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class GithubAppInstallResource extends Resource
{
    protected static ?string $model = GithubAppInstall::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $cluster = SynoPkgHub::class;

    protected static bool $isScopedToTenant = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('id')->required(),
                Select::make('app_id')
                    ->relationship('app', 'name')
                    ->required(),
                TextInput::make('user_id')->required(),
                TextInput::make('access_token')->label('Access Token (Encrypted)')->disabled(),
                TextInput::make('refresh_token')->label('Refresh Token (Encrypted)')->disabled(),
                DateTimePicker::make('token_expires_at'),
                TextInput::make('target_type'),
                TextInput::make('target_id'),
                TextInput::make('status'),
                DateTimePicker::make('installed_at'),
                DateTimePicker::make('uninstalled_at'),
                TextInput::make('metadata')->label('Metadata (JSON)'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('app.name')->label('App')->sortable(),
                Tables\Columns\TextColumn::make('user_id')->sortable(),
                Tables\Columns\TextColumn::make('installation_id')->sortable(),
                Tables\Columns\TextColumn::make('webhook_secret'),
            ])
            ->filters([
                //
            ])
            ->actions([
                //
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGithubAppInstalls::route('/'),
            'create' => Pages\CreateGithubAppInstall::route('/create'),
            'edit' => Pages\EditGithubAppInstall::route('/{record}/edit'),
        ];
    }
}
