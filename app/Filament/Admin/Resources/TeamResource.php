<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TeamResource\Pages;
use App\Models\Team;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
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
    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    /**
     * The navigation group for organizing resources.
     */
    protected static ?string $navigationGroup = null;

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
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Team Information')
                    ->description('Basic team information and settings')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Team Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter team name')
                            ->helperText('The team name as it will appear throughout the system')
                            ->live(onBlur: true),

                        Forms\Components\Select::make('user_id')
                            ->label('Team Owner')
                            ->relationship('owner', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->placeholder('Select team owner')
                            ->helperText('The user who owns and manages this team'),

                        Forms\Components\Toggle::make('personal_team')
                            ->label('Personal Team')
                            ->helperText('Whether this is a personal team (only contains the owner)')
                            ->default(false)
                            ->live()
                            ->disabled(fn (Forms\Get $get) => ! empty($get('users'))),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Team Members')
                    ->description('Manage team members and their roles')
                    ->schema([
                        Forms\Components\Select::make('users')
                            ->label('Team Members')
                            ->relationship('users', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->placeholder('Select team members')
                            ->helperText('Users who belong to this team')
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, $state, Forms\Get $get) {
                                // If members are added and personal_team is true, uncheck it
                                if (! empty($state) && count($state) > 1 && $get('personal_team')) {
                                    $set('personal_team', false);
                                }
                            }),
                    ])
                    ->columns(1)
                    ->hidden(fn (Forms\Get $get) => $get('personal_team')),

                Forms\Components\Section::make('Team Statistics')
                    ->description('Read-only information about team activity')
                    ->schema([
                        Forms\Components\Placeholder::make('users_count')
                            ->label('Total Members')
                            ->content(fn (?Team $record): string => $record ? $record->users()->count().' members' : 'N/A'),

                        Forms\Components\Placeholder::make('tasks_count')
                            ->label('Total Tasks')
                            ->content(fn (?Team $record): string => $record ? $record->tasks()->count().' tasks' : 'N/A'),

                        Forms\Components\Placeholder::make('created_at')
                            ->label('Created At')
                            ->content(fn (?Team $record): string => $record?->created_at?->format('M j, Y g:i A') ?? 'N/A'),

                        Forms\Components\Placeholder::make('updated_at')
                            ->label('Last Updated')
                            ->content(fn (?Team $record): string => $record?->updated_at?->format('M j, Y g:i A') ?? 'N/A'),
                    ])
                    ->columns(2)
                    ->hiddenOn('create'),
            ]);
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
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Team Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Team $record): string => $record->personal_team ? 'Personal Team' : 'Collaborative Team'),

                Tables\Columns\TextColumn::make('owner.name')
                    ->label('Owner')
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-m-user')
                    ->iconColor('primary'),

                Tables\Columns\IconColumn::make('personal_team')
                    ->label('Type')
                    ->boolean()
                    ->trueIcon('heroicon-o-home')
                    ->falseIcon('heroicon-o-user-group')
                    ->trueColor('info')
                    ->falseColor('primary')
                    ->tooltip(function ($record) {
                        return $record->personal_team ? 'Personal Team' : 'Collaborative Team';
                    }),

                Tables\Columns\TextColumn::make('users_count')
                    ->label('Members')
                    ->counts('users')
                    ->sortable()
                    ->badge()
                    ->color('success')
                    ->icon('heroicon-m-users'),

                Tables\Columns\TextColumn::make('tasks_count')
                    ->label('Tasks')
                    ->counts('tasks')
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-m-clipboard-document-list'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->tooltip(fn ($record) => $record->created_at->format('F j, Y g:i A')),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->tooltip(fn ($record) => $record->updated_at->format('F j, Y g:i A')),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('personal_team')
                    ->label('Team Type')
                    ->placeholder('All teams')
                    ->trueLabel('Personal teams')
                    ->falseLabel('Collaborative teams')
                    ->queries(
                        true: fn (Builder $query) => $query->where('personal_team', true),
                        false: fn (Builder $query) => $query->where('personal_team', false),
                    ),

                Tables\Filters\SelectFilter::make('owner')
                    ->label('Team Owner')
                    ->relationship('owner', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('members_count')
                    ->form([
                        Forms\Components\TextInput::make('min_members')
                            ->label('Minimum members')
                            ->numeric()
                            ->placeholder('0'),
                        Forms\Components\TextInput::make('max_members')
                            ->label('Maximum members')
                            ->numeric()
                            ->placeholder('100'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['min_members'],
                                fn (Builder $query, $min): Builder => $query->has('users', '>=', $min),
                            )
                            ->when(
                                $data['max_members'],
                                fn (Builder $query, $max): Builder => $query->has('users', '<=', $max),
                            );
                    }),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('Created from')
                            ->placeholder('Select start date'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Created until')
                            ->placeholder('Select end date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('View')
                    ->icon('heroicon-o-eye'),

                Tables\Actions\EditAction::make()
                    ->label('Edit')
                    ->icon('heroicon-o-pencil'),

                Tables\Actions\Action::make('view_members')
                    ->label('Members')
                    ->icon('heroicon-o-users')
                    ->color('info')
                    ->modalHeading(fn (Team $record) => "Members of {$record->name}")
                    ->modalDescription('Team members and their roles')
                    ->modalContent(fn (Team $record) => view('filament.admin.teams.members-modal', ['team' => $record]))
                    ->modalActions([
                        Tables\Actions\Action::make('close')
                            ->label('Close')
                            ->color('gray')
                            ->close(),
                    ]),

                Tables\Actions\DeleteAction::make()
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->requiresConfirmation()
                    ->modalHeading('Delete Team')
                    ->modalDescription(
                        fn (Team $record) => $record->personal_team
                            ? 'Are you sure you want to delete this personal team? This will affect the owner\'s account settings.'
                            : 'Are you sure you want to delete this team? All team members will lose access to team resources.'
                    )
                    ->modalSubmitActionLabel('Yes, delete')
                    ->successNotificationTitle('Team deleted successfully'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Create Team')
                    ->icon('heroicon-o-plus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->requiresConfirmation()
                        ->modalHeading('Delete Selected Teams')
                        ->modalDescription('Are you sure you want to delete the selected teams? This action cannot be undone.')
                        ->modalSubmitActionLabel('Yes, delete all'),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    /**
     * Get the pages available for this resource.
     *
     * @return array<string, \Filament\Resources\Pages\PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'view' => Pages\ViewTeam::route('/{record}'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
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
            Tables\Actions\ViewAction::make()
                ->url(static::getUrl('view', ['record' => $record])),
            Tables\Actions\EditAction::make()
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
