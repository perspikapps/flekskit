<?php

declare(strict_types=1);

namespace Modules\Skedulr\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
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
                    ->description('Basic task details and description')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Task Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Enter task title')
                                    ->columnSpan(2),

                                Textarea::make('description')
                                    ->label('Description')
                                    ->placeholder('Enter task description')
                                    ->rows(3)
                                    ->columnSpan(2),

                                Textarea::make('notes')
                                    ->label('Additional Notes')
                                    ->placeholder('Any additional notes or comments')
                                    ->rows(2)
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
                                    ->relationship('owner', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Select::make('assigned_to')
                                    ->label('Assigned To')
                                    ->relationship('assignedUser', 'name')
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
                                    ->relationship('dependsOnTask', 'id')
                                    ->getOptionLabelFromRecordUsing(static fn (Task $record): string => $record->parentTask?->name ?? "Task #{$record->id}")
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Select dependency'),
                            ]),

                        DateTimePicker::make('completed_at')
                            ->label('Completed At')
                            ->placeholder('Completion date and time'),
                    ]),

                Section::make('Recurrence & Calendar')
                    ->description('Recurring task and calendar integration settings')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                KeyValue::make('recurrence_rules')
                                    ->label('Recurrence Rules')
                                    ->keyLabel('Rule')
                                    ->valueLabel('Value')
                                    ->placeholder('Add recurrence rules'),

                                DateTimePicker::make('recurrence_end')
                                    ->label('Recurrence End Date')
                                    ->placeholder('When recurrence ends'),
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
                            ->valueLabel('Value')
                            ->placeholder('Add custom metadata'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Task Name')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->limit(50),

                BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'secondary' => Task::STATUS_DRAFT,
                        'warning' => Task::STATUS_PENDING,
                        'info' => Task::STATUS_ACCEPTED,
                        'primary' => Task::STATUS_IN_PROGRESS,
                        'success' => Task::STATUS_COMPLETED,
                        'danger' => Task::STATUS_CANCELLED,
                        'gray' => Task::STATUS_REFUSED,
                        'orange' => Task::STATUS_ON_HOLD,
                    ])
                    ->url(static fn (Task $record): string => static::getUrl('index', ['tableFilters' => ['status' => ['value' => $record->status]]]))
                    ->openUrlInNewTab(false),

                BadgeColumn::make('priority')
                    ->label('Priority')
                    ->colors([
                        'secondary' => Task::PRIORITY_LOW,
                        'primary' => Task::PRIORITY_NORMAL,
                        'warning' => Task::PRIORITY_HIGH,
                        'danger' => Task::PRIORITY_URGENT,
                    ])
                    ->url(static fn (Task $record): string => static::getUrl('index', ['tableFilters' => ['priority' => ['value' => $record->priority]]]))
                    ->openUrlInNewTab(false),

                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->searchable()
                    ->sortable()
                    ->url(static fn (Task $record): string => static::getUrl('index', ['tableFilters' => ['owner' => ['value' => $record->owner_id]]]))
                    ->color('primary'),

                TextColumn::make('assignedUser.name')
                    ->label('Assigned To')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Unassigned')
                    ->url(static fn (Task $record): string => $record->assigned_to ? static::getUrl('index', ['tableFilters' => ['assigned_to' => ['value' => $record->assigned_to]]]) : '#')
                    ->color('info'),

                BadgeColumn::make('task_type')
                    ->label('Type')
                    ->colors([
                        'secondary' => Task::TASK_TYPE_NORMAL,
                        'success' => Task::TASK_TYPE_START_POINT,
                        'danger' => Task::TASK_TYPE_END_POINT,
                        'warning' => Task::TASK_TYPE_MILESTONE,
                        'primary' => Task::TASK_TYPE_RECURRING,
                    ])
                    ->url(static fn (Task $record): string => static::getUrl('index', ['tableFilters' => ['task_type' => ['value' => $record->task_type]]]))
                    ->openUrlInNewTab(false),

                TextColumn::make('progress_percentage')
                    ->label('Progress')
                    ->formatStateUsing(static fn (string $state): string => $state.'%')
                    ->sortable()
                    ->color(static function ($state) {
                        return match (true) {
                            $state === 100 => 'success',
                            $state >= 75 => 'warning',
                            $state >= 50 => 'primary',
                            $state >= 25 => 'info',
                            default => 'secondary',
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
                    ->color(static function ($record) {
                        return $record->isOverdue() ? 'danger' : 'secondary';
                    }),

                BadgeColumn::make('overdue_status')
                    ->label('Status')
                    ->getStateUsing(static function ($record) {
                        if ($record->isCompleted()) {
                            return 'completed';
                        }
                        if ($record->isOverdue()) {
                            return 'overdue';
                        }

                        return 'on_time';
                    })
                    ->colors([
                        'success' => 'completed',
                        'danger' => 'overdue',
                        'primary' => 'on_time',
                    ])
                    ->formatStateUsing(static function ($state) {
                        return match ($state) {
                            'completed' => 'Completed',
                            'overdue' => 'Overdue',
                            'on_time' => 'On Time',
                        };
                    })
                    ->url(static function (Task $record): string {
                        $filter = match (true) {
                            $record->isCompleted() => 'completed',
                            $record->isOverdue() => 'overdue',
                            default => 'on_time',
                        };

                        return static::getUrl('index', ['tableFilters' => ['overdue_status' => ['value' => $filter]]]);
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
                    ->relationship('owner', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('assigned_to')
                    ->label('Assigned To')
                    ->relationship('assignedUser', 'name')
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
                    ->query(static function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            static function (Builder $query, $value): Builder {
                                return match ($value) {
                                    'completed' => $query->where('status', Task::STATUS_COMPLETED),
                                    'overdue' => $query->where('end_date', '<', now())
                                        ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED]),
                                    'on_time' => $query->where(static function ($q): void {
                                        $q->where('end_date', '>=', now())
                                            ->orWhereNull('end_date');
                                    })->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED]),
                                };
                            }
                        );
                    }),

                Filter::make('has_dependencies')
                    ->label('Has Dependencies')
                    ->query(static fn (Builder $query): Builder => $query->whereNotNull('depends_on_task_id')),

                Filter::make('is_blocking')
                    ->label('Is Blocking Others')
                    ->query(static fn (Builder $query): Builder => $query->whereHas('dependentTasks')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),

                Action::make('mark_completed')
                    ->label('Mark Completed')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(static fn (Task $record): bool => ! $record->isCompleted())
                    ->action(static function (Task $record): void {
                        $record->markAsCompleted();
                    })
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),

                    BulkAction::make('mark_completed')
                        ->label('Mark Completed')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(static function ($records): void {
                            foreach ($records as $record) {
                                $record->markAsCompleted();
                            }
                        })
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
                        ->action(static function ($records, array $data): void {
                            foreach ($records as $record) {
                                $record->update(['priority' => $data['priority']]);
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [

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
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'warning' : 'primary';
    }
}
