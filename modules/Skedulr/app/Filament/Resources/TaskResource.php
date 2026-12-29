<?php

namespace Modules\Skedulr\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Skedulr\Actions\CheckTaskPlan;
use Modules\Skedulr\Actions\CompleteTask;
use Modules\Skedulr\Filament\Clusters\Skedulr;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\CreateTask;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\EditTask;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\ListTasks;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\ViewTask;
use Modules\Skedulr\Models\Task;

/**
 * Skedulr Task Resource
 *
 * @description Complete Filament resource for managing Skedulr tasks with full CRUD operations
 */
class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $recordTitleAttribute = 'title';

    // Otherwise a title attribute adds a search box to the whole panel
    protected static bool $isGloballySearchable = false;

    protected static ?string $cluster = Skedulr::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = null;

    protected static ?string $navigationLabel = 'Tasks';

    protected static ?string $modelLabel = 'Task';

    protected static ?string $pluralModelLabel = 'Tasks';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Task Information')
                    ->description('Basic task details')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Task Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Enter task title')
                                    ->columnSpan(2),

                                Textarea::make('notes')
                                    ->label('Notes')
                                    ->placeholder('What has to be done')
                                    ->rows(4)
                                    ->columnSpan(2),
                            ]),
                    ]),

                Section::make('Assignment & Ownership')
                    ->description('Task assignment and ownership')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('owner_id')
                                    ->label('Task Owner')
                                    ->relationship('owner', 'name', static::limitToTeam(...))
                                    ->searchable()
                                    ->preload()
                                    ->default(fn (): ?int => Auth::id())
                                    ->required(),

                                Select::make('assigned_to')
                                    ->label('Assigned To')
                                    ->relationship('assignedUser', 'name', static::limitToTeam(...))
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select assignee'),
                            ]),
                    ]),

                Section::make('Scheduling & Timeline')
                    ->description('Task scheduling and timeline management')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DateTimePicker::make('start_date')
                                    ->label('Start Date')
                                    ->placeholder('Select start date and time'),

                                DateTimePicker::make('end_date')
                                    ->label('End Date')
                                    ->placeholder('Select end date and time'),

                                DateTimePicker::make('min_start_date')
                                    ->label('Minimum Start Date')
                                    ->placeholder('Earliest possible start'),

                                DateTimePicker::make('max_start_date')
                                    ->label('Maximum Start Date')
                                    ->placeholder('Latest possible start'),

                                DateTimePicker::make('min_end_date')
                                    ->label('Minimum End Date')
                                    ->placeholder('Earliest possible end'),

                                DateTimePicker::make('max_end_date')
                                    ->label('Maximum End Date')
                                    ->placeholder('Latest possible end'),
                            ]),
                    ]),

                Section::make('Task Properties')
                    ->description('Task type, status, and priority settings')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('task_type')
                                    ->label('Task Type')
                                    ->options(Task::getTaskTypes())
                                    ->default(Task::TASK_TYPE_NORMAL)
                                    ->required(),

                                Select::make('status')
                                    ->label('Status')
                                    ->options(Task::getStatuses())
                                    ->default(Task::STATUS_PENDING)
                                    ->required(),

                                Select::make('priority')
                                    ->label('Priority')
                                    ->options(Task::getPriorities())
                                    ->default(Task::PRIORITY_NORMAL)
                                    ->required(),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('category')
                                    ->label('Category')
                                    ->placeholder('Task category'),

                                TextInput::make('estimated_duration_minutes')
                                    ->label('Estimated Duration (minutes)')
                                    ->numeric()
                                    ->placeholder('Duration in minutes'),
                            ]),
                    ]),

                Section::make('Progress & Dependencies')
                    ->description('Task progress and dependency management')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('progress_percentage')
                                    ->label('Progress (%)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->default(0)
                                    ->suffix('%'),

                                Select::make('depends_on_task_id')
                                    ->label('Depends On Task')
                                    ->relationship('dependsOnTask', 'title', ignoreRecord: true)
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select dependency'),
                            ]),

                        DateTimePicker::make('completed_at')
                            ->label('Completed At')
                            ->placeholder('Completion date and time'),
                    ]),

                Section::make('Recurrence & Calendar')
                    ->description('How the task repeats, and its calendar settings')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('recurrence_rules.freq')
                                    ->label('Repeats')
                                    ->options(Task::getRepeats())
                                    ->placeholder('Does not repeat')
                                    ->helperText('The next task is created when this one is completed.'),

                                DatePicker::make('recurrence_end')
                                    ->label('Repeats Until')
                                    ->helperText('Leave empty to repeat without an end.'),

                                Hidden::make('recurrence_rules.bymonthday'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('ics_uid')
                                    ->label('ICS UID')
                                    ->placeholder('Calendar integration UID')
                                    ->disabled(),

                                DateTimePicker::make('last_email_sent')
                                    ->label('Last Email Sent')
                                    ->disabled(),
                            ]),
                    ]),

                Section::make('Metadata & Tags')
                    ->description('Additional metadata and tags')
                    ->schema([
                        TagsInput::make('tags')
                            ->label('Tags')
                            ->placeholder('Add tags'),

                        TagsInput::make('email_participants')
                            ->label('Email Participants')
                            ->placeholder('Add email addresses'),

                        KeyValue::make('metadata')
                            ->label('Additional Metadata')
                            ->keyLabel('Key')
                            ->valueLabel('Value'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Task Name')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->limit(50),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Task::getStatuses()[$state] ?? $state)
                    ->color(static::statusColor(...))
                    ->url(fn (Task $record): string => static::getUrl('index', ['filters' => ['status' => ['values' => [$record->status]]]]))
                    ->openUrlInNewTab(false),

                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Task::getPriorities()[$state] ?? $state)
                    ->color(static::priorityColor(...))
                    ->url(fn (Task $record): string => static::getUrl('index', ['filters' => ['priority' => ['values' => [$record->priority]]]]))
                    ->openUrlInNewTab(false),

                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->searchable()
                    ->sortable()
                    ->url(fn (Task $record): string => static::getUrl('index', ['filters' => ['owner' => ['value' => $record->owner_id]]]))
                    ->color('primary')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('assignedUser.name')
                    ->label('Assigned To')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Unassigned')
                    ->url(fn (Task $record): ?string => $record->assigned_to ? static::getUrl('index', ['filters' => ['assigned_to' => ['value' => $record->assigned_to]]]) : null)
                    ->color('info'),

                TextColumn::make('task_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Task::getTaskTypes()[$state] ?? $state)
                    ->color(static::typeColor(...))
                    ->url(fn (Task $record): string => static::getUrl('index', ['filters' => ['task_type' => ['values' => [$record->task_type]]]]))
                    ->openUrlInNewTab(false)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('progress_percentage')
                    ->label('Progress')
                    ->formatStateUsing(fn (string $state): string => $state.'%')
                    ->sortable()
                    ->color(function ($state) {
                        return match (true) {
                            $state == 100 => 'success',
                            $state >= 75 => 'warning',
                            $state >= 50 => 'primary',
                            $state >= 25 => 'info',
                            default => 'gray',
                        };
                    }),

                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->placeholder('Not set'),

                TextColumn::make('end_date')
                    ->label('End Date')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->placeholder('Not set')
                    ->color(function ($record) {
                        return $record->isOverdue() ? 'danger' : 'gray';
                    }),

                TextColumn::make('overdue_status')
                    ->label('Due')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        if ($record->isCompleted()) {
                            return 'completed';
                        }
                        if ($record->isOverdue()) {
                            return 'overdue';
                        }

                        return 'on_time';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'overdue' => 'danger',
                        default => 'primary',
                    })
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            'completed' => 'Completed',
                            'overdue' => 'Overdue',
                            'on_time' => 'On Time',
                        };
                    })
                    ->url(function (Task $record): string {
                        $filter = match (true) {
                            $record->isCompleted() => 'completed',
                            $record->isOverdue() => 'overdue',
                            default => 'on_time',
                        };

                        return static::getUrl('index', ['filters' => ['overdue_status' => ['value' => $filter]]]);
                    })
                    ->openUrlInNewTab(false),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(Task::getStatuses())
                    ->multiple(),

                SelectFilter::make('priority')
                    ->options(Task::getPriorities())
                    ->multiple(),

                SelectFilter::make('task_type')
                    ->label('Task Type')
                    ->options(Task::getTaskTypes())
                    ->multiple(),

                SelectFilter::make('owner')
                    ->relationship('owner', 'name', static::limitToTeam(...))
                    ->searchable()
                    ->preload(),

                SelectFilter::make('assigned_to')
                    ->label('Assigned To')
                    ->relationship('assignedUser', 'name', static::limitToTeam(...))
                    ->searchable()
                    ->preload(),

                Filter::make('overdue_status')
                    ->label('Overdue Status')
                    ->schema([
                        Select::make('value')
                            ->options([
                                'completed' => 'Completed',
                                'overdue' => 'Overdue',
                                'on_time' => 'On Time',
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            function (Builder $query, $value): Builder {
                                return match ($value) {
                                    'completed' => $query->where('status', Task::STATUS_COMPLETED),
                                    'overdue' => $query->where('end_date', '<', now())
                                        ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED]),
                                    'on_time' => $query->where(function ($q) {
                                        $q->where('end_date', '>=', now())
                                            ->orWhereNull('end_date');
                                    })->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED]),
                                };
                            }
                        );
                    }),

                Filter::make('has_dependencies')
                    ->label('Has Dependencies')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('depends_on_task_id')),

                Filter::make('is_blocking')
                    ->label('Is Blocking Others')
                    ->query(fn (Builder $query): Builder => $query->whereHas('dependentTasks')),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),

                    Action::make('mark_completed')
                        ->label('Mark Completed')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Task $record): bool => ! $record->isCompleted())
                        ->action(fn (Task $record) => static::complete([$record]))
                        ->requiresConfirmation(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),

                    BulkAction::make('mark_completed')
                        ->label('Mark Completed')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => static::complete($records))
                        ->requiresConfirmation(),

                    BulkAction::make('update_priority')
                        ->label('Update Priority')
                        ->icon('heroicon-o-flag')
                        ->schema([
                            Select::make('priority')
                                ->label('New Priority')
                                ->options(Task::getPriorities())
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            foreach ($records as $record) {
                                $record->update(['priority' => $data['priority']]);
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Complete tasks, and tell the user which ones still wait for another task.
     *
     * @param  iterable<Task>  $tasks
     */
    public static function complete(iterable $tasks): void
    {
        $waiting = collect($tasks);

        // Completing one task can unblock another task of the same selection
        do {
            $count = $waiting->count();
            $messages = [];
            $waiting = $waiting->filter(function (Task $task) use (&$messages): bool {
                try {
                    app(CompleteTask::class)->handle($task);

                    return false;
                } catch (ValidationException $exception) {
                    $messages[] = $exception->getMessage();

                    return true;
                }
            });
        } while ($waiting->isNotEmpty() && $waiting->count() < $count);

        if ($messages) {
            Notification::make()
                ->title('Not completed')
                ->body(e(implode(' ', $messages)))
                ->warning()
                ->send();
        }
    }

    /**
     * Refuse a form whose dates or dependency cannot work.
     *
     * @throws ValidationException
     */
    public static function validatePlan(Task $task): void
    {
        $errors = app(CheckTaskPlan::class)->handle($task);

        if ($errors) {
            throw ValidationException::withMessages(Arr::prependKeysWith($errors, 'data.'));
        }
    }

    public static function statusColor(string $state): string
    {
        return match ($state) {
            Task::STATUS_PENDING, Task::STATUS_ON_HOLD => 'warning',
            Task::STATUS_ACCEPTED => 'info',
            Task::STATUS_IN_PROGRESS => 'primary',
            Task::STATUS_COMPLETED => 'success',
            Task::STATUS_CANCELLED => 'danger',
            default => 'gray',
        };
    }

    public static function priorityColor(string $state): string
    {
        return match ($state) {
            Task::PRIORITY_NORMAL => 'primary',
            Task::PRIORITY_HIGH => 'warning',
            Task::PRIORITY_URGENT => 'danger',
            default => 'gray',
        };
    }

    public static function typeColor(string $state): string
    {
        return match ($state) {
            Task::TASK_TYPE_START_POINT => 'success',
            Task::TASK_TYPE_END_POINT => 'danger',
            Task::TASK_TYPE_MILESTONE => 'warning',
            default => 'gray',
        };
    }

    /**
     * Limit a user query to the members of the current team.
     */
    protected static function limitToTeam(Builder $query): Builder
    {
        return $query->whereKey(Filament::getTenant()->allUsers()->modelKeys());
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
            'index' => ListTasks::route('/'),
            'create' => CreateTask::route('/create'),
            'view' => ViewTask::route('/{record}'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getEloquentQuery()->count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getEloquentQuery()->count() > 10 ? 'warning' : 'primary';
    }
}
