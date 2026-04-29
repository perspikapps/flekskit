<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UserResource\Pages\CreateUser;
use App\Filament\Admin\Resources\UserResource\Pages\EditUser;
use App\Filament\Admin\Resources\UserResource\Pages\ListUsers;
use App\Filament\Admin\Resources\UserResource\Pages\ViewUser;
use App\Models\Team;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * User Resource for Filament Admin Panel
 *
 * This resource provides a complete CRUD interface for managing users within the Filament admin panel.
 * It follows SOLID principles by maintaining single responsibility for user management operations
 * and implementing proper separation of concerns between form, table, and page configurations.
 *
 * @description Filament resource for managing users with team assignments and profile information
 */
class UserResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = User::class;

    /**
     * The navigation icon for this resource.
     *
     * Using a user-related icon to provide clear visual identification
     * in the admin panel navigation.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    /**
     * The navigation group for organizing resources.
     */
    protected static string|\UnitEnum|null $navigationGroup = null;

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 1;

    /**
     * The ownership relationship name for tenant model.
     */
    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation group for this resource.
     *
     * Uses the same translation key as Filament Shield to ensure consistency
     * across all admin-related resources.
     */
    public static function getNavigationGroup(): ?string
    {
        return __('filament-shield::filament-shield.nav.group');
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    /**
     * Define the form schema for creating and editing users.
     *
     * This form follows Laravel and Filament best practices by providing
     * clear field definitions, validation rules, and proper relationships.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components(
                [
                    Section::make('User Information')
                        ->description('Basic user profile information')
                        ->schema(
                            [
                                TextInput::make('name')
                                    ->label('Full Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Enter full name')
                                    ->helperText('The user\'s full name as it will appear throughout the system'),

                                TextInput::make('email')
                                    ->label('Email Address')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->placeholder('user@example.com')
                                    ->helperText('A valid email address that will be used for login and notifications'),

                                DateTimePicker::make('email_verified_at')
                                    ->label('Email Verified At')
                                    ->placeholder('Select date and time')
                                    ->helperText('When the user\'s email was verified (leave empty for unverified)')
                                    ->hiddenOn('create'),
                            ]
                        )
                        ->columns(2),

                    Section::make('Authentication')
                        ->description('Password and security settings')
                        ->schema(
                            [
                                TextInput::make('password')
                                    ->label('Password')
                                    ->password()
                                    ->required(static fn (string $context): bool => $context === 'create')
                                    ->dehydrated(static fn ($state) => filled($state))
                                    ->dehydrateStateUsing(static fn ($state) => Hash::make($state))
                                    ->placeholder('Enter secure password')
                                    ->helperText('Minimum 8 characters recommended. Leave empty to keep current password when editing.'),

                                DateTimePicker::make('two_factor_confirmed_at')
                                    ->label('Two Factor Confirmed At')
                                    ->placeholder('Select date and time')
                                    ->helperText('When two-factor authentication was confirmed (leave empty if not enabled)')
                                    ->hiddenOn('create'),
                            ]
                        )
                        ->columns(2),

                    Section::make('Team Assignments')
                        ->description('Manage user team memberships and current team')
                        ->schema(
                            [
                                Select::make('teams')
                                    ->label('Team Memberships')
                                    ->relationship('teams', 'name')
                                    ->multiple()
                                    ->options(
                                        static function () {
                                            $currentTeam = Filament::getTenant();
                                            if ($currentTeam) {
                                                return [$currentTeam->id => $currentTeam->name];
                                            }

                                            return Team::all()->pluck('name', 'id');
                                        }
                                    )
                                    ->default(
                                        static function () {
                                            $currentTeam = Filament::getTenant();

                                            return $currentTeam ? [$currentTeam->id] : [];
                                        }
                                    )
                                    ->live()
                                    ->required()
                                    ->helperText('Teams this user belongs to')
                                    ->afterStateUpdated(
                                        static function (Set $set, $state): void {
                                            $set('current_team_id', $state[0] ?? null);
                                        }
                                    ),
                                Select::make('current_team_id')
                                    ->label('Current Team')
                                    ->relationship(
                                        'teams',
                                        'name',
                                        modifyQueryUsing: static function (Builder $query, Get $get) {
                                            $teams = $get('teams');

                                            return empty($teams) ? $query : $query->whereIn('team_id', $get('teams'));
                                        }
                                    )
                                    ->default(
                                        static function () {
                                            $currentTeam = Filament::getTenant();

                                            return $currentTeam?->id;
                                        }
                                    )
                                    ->required()
                                    ->placeholder(static fn (Get $get): string => empty($get('teams')) ? 'First select teams' : 'Select current team')
                                    ->helperText('The team that is currently active for this user (must be one of the selected teams)')
                                    ->disabled(static fn (Get $get) => empty($get('teams')))

                                    ->live(),
                            ]
                        )
                        ->columns(2),

                    Section::make('Roles and Permissions')
                        ->description('Assign roles and permissions to the user')
                        ->schema(
                            [
                                CheckboxList::make('roles')
                                    ->relationship(name: 'roles', titleAttribute: 'name')
                                    ->saveRelationshipsUsing(
                                        static function (Model $record, $state): void {
                                            $record->roles()->syncWithPivotValues($state, [config('permission.column_names.team_foreign_key') => getPermissionsTeamId()]);
                                        }
                                    )
                                    ->searchable(),
                            ]
                        )
                        ->columns(2),
                ]
            );
    }

    /**
     * Define the table schema for listing users.
     *
     * This table provides a comprehensive overview of users with proper
     * relationships display, filtering, and sorting capabilities.
     */
    public static function table(Table $table): Table
    {
        // Exclude the current user from the table listing
        $currentUserId = Auth::user()->id;

        return $table
            ->columns(
                [
                    ImageColumn::make('profile_photo_url')
                        ->label('Photo')
                        ->circular()
                        ->defaultImageUrl(
                            static function ($record) {
                                return 'https://ui-avatars.com/api/?name='.urlencode($record->name).'&color=7F9CF5&background=EBF4FF';
                            }
                        ),
                    TextColumn::make('name')
                        ->label('Name')
                        ->searchable()
                        ->sortable()
                        ->weight('bold'),
                    TextColumn::make('email')
                        ->label('Email')
                        ->searchable()
                        ->sortable()
                        ->copyable()
                        ->copyMessage('Email address copied')
                        ->icon('heroicon-m-envelope'),
                    IconColumn::make('email_verified_at')
                        ->label('Verified')
                        ->boolean()
                        ->trueIcon('heroicon-o-check-circle')
                        ->falseIcon('heroicon-o-x-circle')
                        ->trueColor('success')
                        ->falseColor('danger')
                        ->tooltip(
                            static function ($record) {
                                return $record->email_verified_at
                                ? 'Verified on '.$record->email_verified_at->format('M j, Y')
                                : 'Email not verified';
                            }
                        ),
                    TextColumn::make('currentTeam.name')
                        ->label('Current Team')
                        ->sortable()
                        ->searchable()
                        ->badge()
                        ->color('primary')
                        ->default('No team')
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('teams')
                        ->label('Teams')
                        ->badge()
                        ->separator(',')
                        ->formatStateUsing(static fn ($state) => $state->name ?? 'No teams')
                        ->limit(3)
                        ->tooltip(
                            static function ($record) {
                                $teams = $record->teams->pluck('name')->toArray();

                                return count($teams) > 3 ? implode(', ', $teams) : null;
                            }
                        ),
                    TextColumn::make('tasks_count')
                        ->label('Tasks')
                        ->counts('tasks')
                        ->sortable()
                        ->badge()
                        ->color('info'),
                    IconColumn::make('two_factor_confirmed_at')
                        ->label('2FA')
                        ->boolean()
                        ->trueIcon('heroicon-o-shield-check')
                        ->falseIcon('heroicon-o-shield-exclamation')
                        ->trueColor('success')
                        ->falseColor('warning')
                        ->tooltip(
                            static function ($record) {
                                return $record->two_factor_confirmed_at
                                ? 'Two-factor authentication enabled'
                                : 'Two-factor authentication disabled';
                            }
                        ),
                    TextColumn::make('created_at')
                        ->label('Created')
                        ->dateTime()
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('updated_at')
                        ->label('Updated')
                        ->dateTime()
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]
            )
            ->filters(
                [
                    TernaryFilter::make('email_verified_at')
                        ->label('Email Verified')
                        ->placeholder('All users')
                        ->trueLabel('Verified users')
                        ->falseLabel('Unverified users')
                        ->queries(
                            true: static fn (Builder $query) => $query->whereNotNull('email_verified_at'),
                            false: static fn (Builder $query) => $query->whereNull('email_verified_at'),
                        ),
                    TernaryFilter::make('two_factor_confirmed_at')
                        ->label('Two Factor Auth')
                        ->placeholder('All users')
                        ->trueLabel('2FA Enabled')
                        ->falseLabel('2FA Disabled')
                        ->queries(
                            true: static fn (Builder $query) => $query->whereNotNull('two_factor_confirmed_at'),
                            false: static fn (Builder $query) => $query->whereNull('two_factor_confirmed_at'),
                        ),
                    Filter::make('created_at')
                        ->schema(
                            [
                                DatePicker::make('created_from')
                                    ->label('Created from')
                                    ->placeholder('Select start date'),
                                DatePicker::make('created_until')
                                    ->label('Created until')
                                    ->placeholder('Select end date'),
                            ]
                        )
                        ->query(
                            static function (Builder $query, array $data): Builder {
                                return $query
                                    ->when(
                                        $data['created_from'],
                                        static fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                                    )
                                    ->when(
                                        $data['created_until'],
                                        static fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                                    );
                            }
                        ),
                ]
            )
            ->recordActions(
                [
                    ViewAction::make()
                        ->label('View')
                        ->icon('heroicon-o-eye'),
                    EditAction::make()
                        ->label('Edit')
                        ->icon('heroicon-o-pencil'),
                    DeleteAction::make()
                        ->label('Delete')
                        ->icon('heroicon-o-trash')
                        ->requiresConfirmation()
                        ->modalHeading('Delete User')
                        ->disabled(static fn ($record) => $record->id === $currentUserId)
                        ->modalDescription('Are you sure you want to delete this user? This action cannot be undone.')
                        ->modalSubmitActionLabel('Yes, delete'),
                ]
            )
            ->toolbarActions(
                [
                    BulkActionGroup::make(
                        [
                            DeleteBulkAction::make()
                                ->requiresConfirmation()
                                ->modalHeading('Delete Selected Users')
                                ->modalDescription('Are you sure you want to delete the selected users? This action cannot be undone.')
                                ->modalSubmitActionLabel('Yes, delete all'),
                        ]
                    ),
                ]
            )
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Get the pages available for this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
