<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TaskResource\Pages;
use App\Filament\App\Resources\TaskResource\Pages\CreateTask;
use App\Filament\App\Resources\TaskResource\Pages\EditTask;
use App\Filament\App\Resources\TaskResource\Pages\ListTasks;
use App\Filament\App\Resources\TaskResource\Pages\ViewTask;
use App\Actions\Settings\GetTaskVisibilitySetting;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task Resource for Filament Admin Panel
 *
 * This resource provides a complete CRUD interface for managing tasks within the Filament admin panel.
 * It follows SOLID principles by maintaining single responsibility for task management operations
 * and implementing proper separation of concerns between form, table, and page configurations.
 *
 * @description Filament resource for managing tasks with user and team assignments
 */
class TaskResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = Task::class;

    /**
     * The navigation icon for this resource.
     *
     * Using a task-related icon to provide clear visual identification
     * in the admin panel navigation.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    /**
     * The navigation label for this resource.
     */
    protected static ?string $navigationLabel = 'My Tasks';

    /**
     * The model label for this resource.
     */
    protected static ?string $modelLabel = 'task';

    /**
     * The plural model label for this resource.
     */
    protected static ?string $pluralModelLabel = 'My Tasks';

    /**
     * The navigation group for organizing resources.
     */
    protected static string|\UnitEnum|null $navigationGroup = 'Task Management';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 1;

    /**
     * Whether this resource is scoped to tenant.
     *
     * Set to false to show tasks from all teams, not just the current tenant team.
     */
    protected static bool $isScopedToTenant = false;

    /**
     * Only show this resource when the admin-controlled task visibility setting is enabled.
     */
    public static function canViewAny(): bool
    {
        return app(GetTaskVisibilitySetting::class)->handle();
    }

    /**
     * Only register in navigation when the admin-controlled task visibility setting is enabled.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return app(GetTaskVisibilitySetting::class)->handle();
    }

    /**
     * Define the form schema for creating and editing tasks.
     *
     * This form follows Laravel and Filament best practices by providing
     * clear field definitions, validation rules, and proper relationships.
     */
    public static function form(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema
            ->components(
                [
                    Section::make('Task Information')
                        ->description('Basic information about the task')
                        ->schema(
                            [
                                TextInput::make('name')
                                    ->label('Task Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Enter task name')
                                    ->helperText('A clear, descriptive name for the task'),

                                Textarea::make('description')
                                    ->label('Description')
                                    ->rows(4)
                                    ->placeholder('Enter detailed task description')
                                    ->helperText('Optional detailed description of what needs to be done')
                                    ->columnSpanFull(),
                            ]
                        )
                        ->columns(2),

                    Section::make('Assignment')
                        ->description('Assign this task to a team and/or user')
                        ->schema(
                            [
                                Select::make('team_id')
                                    ->label('Team')
                                    ->relationship('team', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select a team')
                                    ->helperText('Optional: Assign this task to a specific team')
                                    ->reactive()
                                    ->afterStateUpdated(
                                        function (callable $set, $state) {
                                            // Clear user selection when team changes to avoid conflicts
                                            if ($state) {
                                                $set('user_id', null);
                                            }
                                        }
                                    ),

                                Select::make('user_id')
                                    ->label('Assigned User')
                                    ->options(
                                        function (callable $get) {
                                            $teamId = $get('team_id');
                                            if ($teamId) {
                                                // If a team is selected, only show users from that team
                                                return User::whereHas(
                                                    'teams', function (Builder $query) use ($teamId) {
                                                        $query->where('teams.id', $teamId);
                                                    }
                                                )->pluck('name', 'id');
                                            }

                                            // If no team is selected, show all users
                                            return User::pluck('name', 'id');
                                        }
                                    )
                                    ->searchable()
                                    ->placeholder('Select a user')
                                    ->helperText('Optional: Assign this task to a specific user')
                                    ->reactive(),
                            ]
                        )
                        ->columns(2),
                ]
            );
    }

    /**
     * Filter the query to show tasks visible to the current user.
     *
     * Shows only base tasks (excludes Skedulr tasks) accessible to the user.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        if (! $user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty query
        }

        $query = parent::getEloquentQuery()
            ->accessibleToUser($user);

        // Exclude Skedulr tasks by checking if their ID exists in skedulr_tasks table
        if (Schema::hasTable('skedulr_tasks')) {
            $query->whereNotExists(
                function ($subQuery) {
                    $subQuery->select(DB::raw(1))
                        ->from('skedulr_tasks')
                        ->whereColumn('skedulr_tasks.id', 'tasks.id');
                }
            );
        }

        return $query;
    }

    /**
     * Define the table schema for listing tasks.
     *
     * This table provides a comprehensive overview of tasks with proper
     * relationships display, filtering, and sorting capabilities.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns(
                [
                    TextColumn::make('name')
                        ->label('Task Name')
                        ->searchable()
                        ->sortable()
                        ->weight('bold'),

                    TextColumn::make('description')
                        ->label('Description')
                        ->limit(50)
                        ->tooltip(
                            function (TextColumn $column): ?string {
                                $state = $column->getState();

                                return strlen($state) > 50 ? $state : null;
                            }
                        ),

                    TextColumn::make('team.name')
                        ->label('Team')
                        ->sortable()
                        ->searchable()
                        ->badge()
                        ->color('primary')
                        ->placeholder('No team assigned')
                        ->url(fn ($record): string => $record->team_id ? static::getUrl('index', ['tableFilters' => ['team_id' => ['value' => $record->team_id]]]) : '#')
                        ->openUrlInNewTab(false),

                    TextColumn::make('user.name')
                        ->label('Assigned To')
                        ->sortable()
                        ->searchable()
                        ->badge()
                        ->color('success')
                        ->placeholder('Unassigned')
                        ->url(fn ($record): string => $record->user_id ? static::getUrl('index', ['tableFilters' => ['user_id' => ['value' => $record->user_id]]]) : '#')
                        ->openUrlInNewTab(false),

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
                    SelectFilter::make('team_id')
                        ->label('Team')
                        ->options(
                            function () {
                                $user = Auth::user();
                                if (! $user) {
                                    return [];
                                }

                                // Show ALL teams the user belongs to, regardless of whether they have tasks
                                return Team::whereHas(
                                    'users', function (Builder $query) use ($user) {
                                        $query->where('users.id', $user->id);
                                    }
                                )->pluck('name', 'id')->toArray();
                            }
                        )
                        ->placeholder('All my teams'),

                    SelectFilter::make('user_id')
                        ->label('Assigned User')
                        ->relationship('user', 'name')
                        ->placeholder('All users'),

                    Filter::make('current_team_only')
                        ->label('Current Team Only')
                        ->query(
                            function (Builder $query): Builder {
                                $currentTeam = Filament::getTenant();
                                if ($currentTeam) {
                                    return $query->where('team_id', $currentTeam->id);
                                }

                                return $query;
                            }
                        )
                        ->toggle(),

                    Filter::make('my_tasks')
                        ->label('Tasks assigned to me only')
                        ->query(
                            function (Builder $query): Builder {
                                $user = Auth::user();
                                if ($user) {
                                    return $query->where('user_id', $user->id);
                                }

                                return $query;
                            }
                        )
                        ->toggle(),
                ]
            )
            ->recordActions(
                [
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),

                    Action::make('assign_to_me')
                        ->label('Assign to Me')
                        ->icon('heroicon-o-user')
                        ->color('success')
                        ->visible(fn ($record): bool => $record->user_id !== Auth::id())
                        ->action(
                            function ($record) {
                                $record->update(['user_id' => Auth::id()]);
                            }
                        )
                        ->requiresConfirmation(),
                ]
            )
            ->toolbarActions(
                [
                    BulkActionGroup::make(
                        [
                            DeleteBulkAction::make(),
                            BulkAction::make('assign_team')
                                ->label('Assign to Team')
                                ->icon('heroicon-o-user-group')
                                ->schema(
                                    [
                                        Select::make('team_id')
                                            ->label('Team')
                                            ->relationship('team', 'name')
                                            ->required(),
                                    ]
                                )
                                ->action(
                                    function (array $data, $records) {
                                        foreach ($records as $record) {
                                            $record->update(['team_id' => $data['team_id']]);
                                        }
                                    }
                                ),
                        ]
                    ),
                ]
            )
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Get the relationships that should be eager loaded.
     */
    public static function getRelations(): array
    {
        return [
            // Add relationship managers here if needed
        ];
    }

    /**
     * Get the pages available for this resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListTasks::route('/'),
            'create' => CreateTask::route('/create'),
            'view' => ViewTask::route('/{record}'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }

    /**
     * Get the navigation badge (count of tasks visible to current user).
     *
     * Uses the AccessibleToUser scope from the Task model.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()->count();

        return $count > 0 ? (string) $count : null;
    }

    /**
     * Customize the navigation badge color based on task count.
     *
     * Uses the AccessibleToUser scope from the Task model.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        $count = Task::accessibleToUser(Auth::user())->count();

        if ($count > 10) {
            return 'warning';
        } elseif ($count > 0) {
            return 'success';
        }

        return 'gray';
    }
}
