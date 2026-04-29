<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

/**
 * Shared GitHub App install resource definition.
 */
abstract class GithubAppInstallResource extends Resource
{
    protected static ?string $model = GithubAppInstall::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'App Installations';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-app-installations';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total GitHub App Installations count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                TextColumn::make('id')->sortable(),
                TextColumn::make('app.name')->label('App')->sortable(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->placeholder('N/A')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('target_type')
                    ->badge()
                    ->color(static fn (string $state): string => match ($state) {
                        'user' => 'info',
                        'organization' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('target_id')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(static fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending' => 'warning',
                        'suspended' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('installed_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('uninstalled_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Still installed'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'pending' => 'Pending',
                        'suspended' => 'Suspended',
                    ]),
                SelectFilter::make('target_type')
                    ->options([
                        'user' => 'User',
                        'organization' => 'Organization',
                    ]),
                Filter::make('uninstalled')
                    ->query(static fn (Builder $query): Builder => $query->whereNotNull('uninstalled_at'))
                    ->label('Uninstalled'),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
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
