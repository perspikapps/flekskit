<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

/**
 * GitHub App Install Resource for Admin Panel
 *
 * This resource allows global administrators to view and delete GitHub App installations
 * across all tenants without tenant filtering. Editing is disabled for security.
 */
class GithubAppInstallResource extends Resource
{
    protected static ?string $model = GithubAppInstall::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'App Installations';

    protected static ?string $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-app-installations';

    protected static bool $isScopedToTenant = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('id')->disabled(),
                Select::make('app_id')
                    ->relationship('app', 'name')
                    ->disabled(),
                TextInput::make('user_id')->disabled(),
                TextInput::make('access_token')->label('Access Token (Encrypted)')->disabled(),
                TextInput::make('refresh_token')->label('Refresh Token (Encrypted)')->disabled(),
                DateTimePicker::make('token_expires_at')->disabled(),
                TextInput::make('target_type')->disabled(),
                TextInput::make('target_id')->disabled(),
                TextInput::make('status')->disabled(),
                DateTimePicker::make('installed_at')->disabled(),
                DateTimePicker::make('uninstalled_at')->disabled(),
                TextInput::make('metadata')->label('Metadata (JSON)')->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('app.name')->label('App')->sortable(),
                Tables\Columns\TextColumn::make('user_id')->sortable(),
                Tables\Columns\TextColumn::make('target_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'user' => 'info',
                        'organization' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('target_id')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending' => 'warning',
                        'suspended' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('installed_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('uninstalled_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Still installed'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'pending' => 'Pending',
                        'suspended' => 'Suspended',
                    ]),
                Tables\Filters\SelectFilter::make('target_type')
                    ->options([
                        'user' => 'User',
                        'organization' => 'Organization',
                    ]),
                Tables\Filters\Filter::make('uninstalled')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('uninstalled_at'))
                    ->label('Uninstalled'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListGithubAppInstalls::route('/'),
            'view' => Pages\ViewGithubAppInstall::route('/{record}'),
        ];
    }

    // /**
    // * Only global admin can access this resource
    // */
    // public static function canAccess(): bool
    // {
    //    return Auth::user()?->is_admin ?? false;
    // }
    //
    // /**
    // * Disable creation for admins - installations should come from users
    // */
    // public static function canCreate(): bool
    // {
    //    return false;
    // }
    //
    // /**
    // * Disable editing for security reasons
    // */
    // public static function canEdit($record): bool
    // {
    //    return false;
    // }
}
