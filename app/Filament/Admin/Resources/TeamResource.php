<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TeamResource\Pages\CreateTeam;
use App\Filament\Admin\Resources\TeamResource\Pages\EditTeam;
use App\Filament\Admin\Resources\TeamResource\Pages\ListTeams;
use App\Filament\Admin\Resources\TeamResource\Pages\ViewTeam;
use App\Models\Team;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Team Resource for Filament Admin Panel
 *
 * This resource provides a complete CRUD interface for managing teams within the Filament admin panel.
 * It follows SOLID principles by maintaining single responsibility for team management operations
 * and implementing proper separation of concerns between form, table, and page configurations.
 *
 * @description Filament resource for managing teams with user assignments and organizational structure
 */
class TeamResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = Team::class;

    /**
     * The navigation icon for this resource.
     *
     * Using a team-related icon to provide clear visual identification
     * in the admin panel navigation.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    /**
     * The navigation group for organizing resources.
     */
    protected static string|\UnitEnum|null $navigationGroup = null;

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 2;

    /**
     * Whether this resource is scoped to tenant.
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

    /**
     * Get the navigation badge showing total teams count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    /**
     * Define the form schema for creating and editing teams.
     *
     * This form follows Laravel and Filament best practices by providing
     * clear field definitions, validation rules, and proper relationships.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components(
                [
                    Section::make('Team Information')
                        ->description('Basic team information and settings')
                        ->schema(
                            [
                                TextInput::make('name')
                                    ->label('Team Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Enter team name')
                                    ->helperText('The team name as it will appear throughout the system')
                                    ->live(onBlur: true),

                                Select::make('user_id')
                                    ->label('Team Owner')
                                    ->relationship('owner', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select team owner')
                                    ->helperText('The user who owns and manages this team'),

                                Toggle::make('personal_team')
                                    ->label('Personal Team')
                                    ->helperText('Whether this is a personal team (only contains the owner)')
                                    ->default(false)
                                    ->live()
                                    ->disabled(static fn (Get $get) => ! empty($get('users'))),
                            ]
                        )
                        ->columns(2),

                    Section::make('Team Members')
                        ->description('Manage team members and their roles')
                        ->schema(
                            [
                                Select::make('users')
                                    ->label('Team Members')
                                    ->relationship('users', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select team members')
                                    ->helperText('Users who belong to this team')
                                    ->live()
                                    ->afterStateUpdated(
                                        static function (Set $set, $state, Get $get): void {
                                            // If members are added and personal_team is true, uncheck it
                                            if (! empty($state) && count($state) > 1 && $get('personal_team')) {
                                                $set('personal_team', false);
                                            }
                                        }
                                    ),
                            ]
                        )
                        ->columns(1)
                        ->hidden(static fn (Get $get) => $get('personal_team')),

                    Section::make('Team Statistics')
                        ->description('Read-only information about team activity')
                        ->schema(
                            [
                                Placeholder::make('users_count')
                                    ->label('Total Members')
                                    ->content(static fn (?Team $record): string => $record ? $record->users()->count().' members' : 'N/A'),

                                Placeholder::make('tasks_count')
                                    ->label('Total Tasks')
                                    ->content(static fn (?Team $record): string => $record ? $record->tasks()->count().' tasks' : 'N/A'),

                                Placeholder::make('created_at')
                                    ->label('Created At')
                                    ->content(static fn (?Team $record): string => $record?->created_at?->format('M j, Y g:i A') ?? 'N/A'),

                                Placeholder::make('updated_at')
                                    ->label('Last Updated')
                                    ->content(static fn (?Team $record): string => $record?->updated_at?->format('M j, Y g:i A') ?? 'N/A'),
                            ]
                        )
                        ->columns(2)
                        ->hiddenOn('create'),
                ]
            );
    }

    /**
     * Define the table schema for listing teams.
     *
     * This table provides a comprehensive overview of teams with proper
     * relationships display, filtering, and sorting capabilities.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns(
                [
                    TextColumn::make('name')
                        ->label('Team Name')
                        ->searchable()
                        ->sortable()
                        ->weight('bold')
                        ->description(static fn (Team $record): string => $record->personal_team ? 'Personal Team' : 'Collaborative Team'),

                    TextColumn::make('owner.name')
                        ->label('Owner')
                        ->searchable()
                        ->sortable()
                        ->icon('heroicon-m-user')
                        ->iconColor('primary'),

                    IconColumn::make('personal_team')
                        ->label('Type')
                        ->boolean()
                        ->trueIcon('heroicon-o-home')
                        ->falseIcon('heroicon-o-user-group')
                        ->trueColor('info')
                        ->falseColor('primary')
                        ->tooltip(
                            static function ($record) {
                                return $record->personal_team ? 'Personal Team' : 'Collaborative Team';
                            }
                        ),

                    TextColumn::make('users_count')
                        ->label('Members')
                        ->counts('users')
                        ->sortable()
                        ->badge()
                        ->color('success')
                        ->icon('heroicon-m-users'),

                    TextColumn::make('tasks_count')
                        ->label('Tasks')
                        ->counts('tasks')
                        ->sortable()
                        ->badge()
                        ->color('info')
                        ->icon('heroicon-m-clipboard-document-list'),

                    TextColumn::make('created_at')
                        ->label('Created')
                        ->dateTime()
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->tooltip(static fn ($record) => $record->created_at->format('F j, Y g:i A')),

                    TextColumn::make('updated_at')
                        ->label('Updated')
                        ->dateTime()
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->tooltip(static fn ($record) => $record->updated_at->format('F j, Y g:i A')),
                ]
            )
            ->filters(
                [
                    TernaryFilter::make('personal_team')
                        ->label('Team Type')
                        ->placeholder('All teams')
                        ->trueLabel('Personal teams')
                        ->falseLabel('Collaborative teams')
                        ->queries(
                            true: static fn (Builder $query) => $query->where('personal_team', true),
                            false: static fn (Builder $query) => $query->where('personal_team', false),
                        ),

                    SelectFilter::make('owner')
                        ->label('Team Owner')
                        ->relationship('owner', 'name')
                        ->searchable()
                        ->preload(),

                    Filter::make('members_count')
                        ->schema(
                            [
                                TextInput::make('min_members')
                                    ->label('Minimum members')
                                    ->numeric()
                                    ->placeholder('0'),
                                TextInput::make('max_members')
                                    ->label('Maximum members')
                                    ->numeric()
                                    ->placeholder('100'),
                            ]
                        )
                        ->query(
                            static function (Builder $query, array $data): Builder {
                                return $query
                                    ->when(
                                        $data['min_members'],
                                        static fn (Builder $query, $min): Builder => $query->has('users', '>=', $min),
                                    )
                                    ->when(
                                        $data['max_members'],
                                        static fn (Builder $query, $max): Builder => $query->has('users', '<=', $max),
                                    );
                            }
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

                    Action::make('view_members')
                        ->label('Members')
                        ->icon('heroicon-o-users')
                        ->color('info')
                        ->modalHeading(static fn (Team $record) => "Members of {$record->name}")
                        ->modalDescription('Team members and their roles')
                        ->modalContent(static fn (Team $record) => view('filament.admin.teams.members-modal', ['team' => $record]))
                        ->modalFooterActions(
                            [
                                Action::make('close')
                                    ->label('Close')
                                    ->color('gray')
                                    ->close(),
                            ]
                        )
                        ->disabled(static fn (Team $record) => $record->personal_team),

                    DeleteAction::make()
                        ->label('Delete')
                        ->icon('heroicon-o-trash')
                        ->requiresConfirmation()
                        ->modalHeading('Delete Team')
                        ->modalDescription(
                            static fn (Team $record) => $record->personal_team
                                ? 'Are you sure you want to delete this personal team? This will affect the owner\'s account settings.'
                                : 'Are you sure you want to delete this team? All team members will lose access to team resources.'
                        )
                        ->modalSubmitActionLabel('Yes, delete')
                        ->successNotificationTitle('Team deleted successfully')
                        ->disabled(static fn (Team $record) => $record->personal_team),
                ]
            )

            ->toolbarActions(
                [
                    BulkActionGroup::make(
                        [
                            DeleteBulkAction::make()
                                ->requiresConfirmation()
                                ->modalHeading('Delete Selected Teams')
                                ->modalDescription('Are you sure you want to delete the selected teams? This action cannot be undone.')
                                ->modalSubmitActionLabel('Yes, delete all'),
                        ]
                    ),
                ]
            )
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    /**
     * Get the pages available for this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListTeams::route('/'),
            'create' => CreateTeam::route('/create'),
            'view' => ViewTeam::route('/{record}'),
            'edit' => EditTeam::route('/{record}/edit'),
        ];
    }

    /**
     * Get the global search result details for a team record.
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Owner' => $record->owner->name,
            'Type' => $record->personal_team ? 'Personal' : 'Collaborative',
            'Members' => $record->users_count.' members',
        ];
    }

    /**
     * Get the global search result actions for a team record.
     */
    public static function getGlobalSearchResultActions(Model $record): array
    {
        return [
            ViewAction::make()
                ->url(static::getUrl('view', ['record' => $record])),
            EditAction::make()
                ->url(static::getUrl('edit', ['record' => $record])),
        ];
    }

    /**
     * Customize the global search attributes.
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'owner.name'];
    }
}
