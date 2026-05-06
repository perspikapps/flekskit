<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Perspikapps\LaravelGithubApp\Actions\SyncInstallationRepositories;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;

/**
 * Shared GitHub App install resource definition.
 */
abstract class GithubAppInstallResource extends Resource
{
    protected static ?string $model = GithubInstallation::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'App Installations';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 30;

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
                TextInput::make('id')
                    ->label('Installation ID')
                    ->helperText('GitHub-assigned installation ID.')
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
                Placeholder::make('target_link')
                    ->label('Target (GitHub Account)')
                    ->content(function ($record): HtmlString|string {
                        if (! $record?->target_login && ! $record?->target_id) {
                            return 'N/A';
                        }

                        $login = $record->target_login;
                        $type = $record->target_type ?? 'user';
                        $id = $record->target_id;

                        if ($login && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,38}$/', $login)) {
                            $url = 'https://github.com/'.rawurlencode($login);

                            return new HtmlString(
                                '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer" class="text-primary-600 hover:underline">'.
                                    e($type.': '.$login).
                                    ' <span class="text-xs text-gray-400">(#'.e($id).')</span></a>'
                            );
                        }

                        return e($type.': #'.$id);
                    }),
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
                TextColumn::make('target_login')
                    ->label('Target')
                    ->formatStateUsing(fn ($state, $record) => $state
                        ? ($record->target_type.': '.$state)
                        : ($record->target_type ? $record->target_type.': #'.$record->target_id : 'N/A'))
                    ->placeholder('N/A')
                    ->url(fn ($record) => ($record->target_login && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,38}$/', $record->target_login))
                        ? 'https://github.com/'.rawurlencode($record->target_login)
                        : null)
                    ->openUrlInNewTab(),
                TextColumn::make('target_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'user' => 'info',
                        'organization' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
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
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('uninstalled_at'))
                    ->label('Uninstalled'),
            ])
            ->recordActions([
                ViewAction::make(),
                static::refreshRepositoriesAction(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Record action that refreshes the installation's repositories.
     * Extracted so Admin can include it alongside an EditAction.
     */
    protected static function refreshRepositoriesAction(): Action
    {
        return Action::make('refresh_repositories')
            ->label('Refresh Repos')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->action(function (GithubInstallation $record): void {
                try {
                    app(SyncInstallationRepositories::class)->handle($record);
                    Notification::make()
                        ->title('Repositories refresh queued')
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
