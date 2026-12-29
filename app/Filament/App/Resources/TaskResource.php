<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TaskResource\Pages;
use App\Filament\App\Resources\TaskResource\Pages\CreateTask;
use App\Filament\App\Resources\TaskResource\Pages\EditTask;
use App\Filament\App\Resources\TaskResource\Pages\ListTasks;
use App\Filament\App\Resources\TaskResource\Pages\ViewTask;
use App\Models\Task;
use App\Models\Team;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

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
     * Define the form schema for creating and editing tasks.
     *
     * This form follows Laravel and Filament best practices by providing
     * clear field definitions, validation rules, and proper relationships.
     */
    public static function form(Schema $schema): Schema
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
                                    ->options(fn (?Task $record): array => static::teamOptions($record))
                                    ->searchable()
                                    ->placeholder('Select a team')
                                    ->helperText('Optional: Assign this task to a specific team')
                                    ->live()
                                    ->afterStateUpdated(
                                        function (Set $set, $state) {
                                            // Clear user selection when team changes to avoid conflicts
                                            if ($state) {
                                                $set('user_id', null);
                                            }
                                        }
                                    ),

                                Select::make('user_id')
                                    ->label('Assigned User')
                                    ->options(fn (Get $get, ?Task $record): array => static::userOptions($get('team_id'), $record))
                                    ->searchable()
                                    ->placeholder('Select a user')
                                    ->helperText('Optional: Assign this task to a specific user')
                                    ->live(),
                            ]
                        )
                        ->columns(2),
                ]
            );
    }

    /**
     * The teams the current user may choose. An assignee who is not in the task's
     * team can still save the task, so its current team stays in the list.
     *
     * Select refuses a submitted value that is not in its options.
     *
     * @return array<int, string>
     */
    protected static function teamOptions(?Task $record = null): array
    {
        return Auth::user()->allTeams()
            ->when($record?->team, fn ($teams, $team) => $teams->push($team))
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The users who may get a task: the members of the chosen team, or only the
     * current user without a team. The current assignee stays in the list.
     *
     * @return array<int, string>
     */
    protected static function userOptions(int|string|null $teamId, ?Task $record = null): array
    {
        $users = isset(static::teamOptions($record)[$teamId])
            ? Team::find($teamId)->allUsers()
            : collect([Auth::user()]);

        return $users
            ->when($record?->team_id == $teamId ? $record?->user : null, fn ($users, $user) => $users->push($user))
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Filter the query to show tasks visible to the current user.
     *
     * Shows only base tasks (not extended by a module) accessible to the user.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        if (! $user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty query
        }

        // Tasks extended by a module (e.g. Skedulr) are managed by that module's own resource
        return parent::getEloquentQuery()
            ->base()
            ->accessibleToUser($user);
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
                        ->url(fn ($record): string => $record->team_id ? static::getUrl('index', ['filters' => ['team_id' => ['value' => $record->team_id]]]) : '#')
                        ->openUrlInNewTab(false),

                    TextColumn::make('user.name')
                        ->label('Assigned To')
                        ->sortable()
                        ->searchable()
                        ->badge()
                        ->color('success')
                        ->placeholder('Unassigned')
                        ->url(fn ($record): string => $record->user_id ? static::getUrl('index', ['filters' => ['user_id' => ['value' => $record->user_id]]]) : '#')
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
                        ->options(fn (): array => static::teamOptions())
                        ->placeholder('All my teams'),

                    SelectFilter::make('user_id')
                        ->label('Assigned User')
                        ->options(fn (): array => Auth::user()->allTeams()->flatMap->allUsers()->push(Auth::user())->pluck('name', 'id')->all())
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
                                            ->options(fn (): array => static::teamOptions())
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
