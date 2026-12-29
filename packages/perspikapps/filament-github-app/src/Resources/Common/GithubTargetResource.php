<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Perspikapps\LaravelGithubApp\Actions\RefreshTargetInstallations;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

/**
 * Shared GitHub Target resource definition.
 */
abstract class GithubTargetResource extends Resource
{
    protected static ?string $model = GithubTarget::class;

    protected static ?string $modelLabel = 'GitHub Target';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Targets';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'github-targets';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total GitHub Targets count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('GitHub Target ID')
                    ->helperText('GitHub numeric user or organisation ID (non-editable)')
                    ->disabled(),
                Placeholder::make('app_link')
                    ->label('GitHub App')
                    ->content(function ($record): HtmlString|string {
                        if (! $record?->app_id) {
                            return 'N/A';
                        }

                        $name = $record->app?->name ?? "App #{$record->app_id}";

                        try {
                            $url = GithubAppResource::getUrl('edit', ['record' => $record->app_id]);

                            return new HtmlString('<a href="'.e($url).'" class="text-primary-600 hover:underline">'.e($name).'</a>');
                        } catch (\Throwable) {
                            return $name;
                        }
                    }),
                TextInput::make('github_target_type')
                    ->label('Type')
                    ->disabled(),
                Placeholder::make('github_target_login_link')
                    ->label('GitHub Login')
                    ->content(function ($record): HtmlString|string {
                        $login = $record?->github_target_login;

                        if (! $login) {
                            return 'N/A';
                        }

                        if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,38}$/', $login)) {
                            $url = 'https://github.com/'.rawurlencode($login);

                            return new HtmlString(
                                '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer" class="text-primary-600 hover:underline">'.e($login).'</a>'
                            );
                        }

                        return e($login);
                    }),
                DateTimePicker::make('token_expires_at')
                    ->label('Token Expires At')
                    ->disabled(),
                DateTimePicker::make('created_at')
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('GitHub ID')
                    ->sortable(),
                TextColumn::make('app.name')
                    ->label('App')
                    ->sortable(),
                TextColumn::make('github_target_login')
                    ->label('Login')
                    ->placeholder('N/A')
                    ->url(fn ($record) => ($record->github_target_login && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,38}$/', $record->github_target_login))
                        ? 'https://github.com/'.rawurlencode($record->github_target_login)
                        : null)
                    ->openUrlInNewTab()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('github_target_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (?string $state): string => match ($state) {
                        'user' => 'info',
                        'organization' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('N/A'),
                TextColumn::make('created_at')
                    ->label('Authorized At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('github_target_type')
                    ->label('Type')
                    ->options([
                        'user' => 'User',
                        'organization' => 'Organization',
                    ]),
            ])
            ->recordActions([
                static::refreshInstallationsAction(),
            ]);
    }

    /**
     * Record action that refreshes the target's GitHub App installations.
     * Extracted so Admin can include it alongside an EditAction.
     */
    protected static function refreshInstallationsAction(): Action
    {
        return Action::make('refresh_installations')
            ->label('Refresh Installations')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->action(function (GithubTarget $record): void {
                try {
                    app(RefreshTargetInstallations::class)->handle($record);
                    Notification::make()
                        ->title('Installations refreshed')
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Refresh failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function getRelations(): array
    {
        return [];
    }
}
