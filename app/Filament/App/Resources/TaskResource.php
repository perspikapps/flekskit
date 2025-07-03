<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TaskResource\Pages;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    /**
     * The navigation group for organizing resources.
     */
    protected static ?string $navigationGroup = 'Task Management';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 1;

    /**
     * Define the form schema for creating and editing tasks.
     *
     * This form follows Laravel and Filament best practices by providing
     * clear field definitions, validation rules, and proper relationships.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Task Information')
                    ->description('Basic information about the task')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Task Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter task name')
                            ->helperText('A clear, descriptive name for the task'),

                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->placeholder('Enter detailed task description')
                            ->helperText('Optional detailed description of what needs to be done')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Assignment')
                    ->description('Assign this task to a team and/or user')
                    ->schema([
                        Forms\Components\Select::make('team_id')
                            ->label('Team')
                            ->relationship('team', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Select a team')
                            ->helperText('Optional: Assign this task to a specific team')
                            ->reactive()
                            ->afterStateUpdated(function (callable $set, $state) {
                                // Clear user selection when team changes to avoid conflicts
                                if ($state) {
                                    $set('user_id', null);
                                }
                            }),

                        Forms\Components\Select::make('user_id')
                            ->label('Assigned User')
                            ->options(function (callable $get) {
                                $teamId = $get('team_id');
                                if ($teamId) {
                                    // If a team is selected, only show users from that team
                                    return User::whereHas('teams', function (Builder $query) use ($teamId) {
                                        $query->where('teams.id', $teamId);
                                    })->pluck('name', 'id');
                                }

                                // If no team is selected, show all users
                                return User::pluck('name', 'id');
                            })
                            ->searchable()
                            ->placeholder('Select a user')
                            ->helperText('Optional: Assign this task to a specific user')
                            ->reactive(),
                    ])
                    ->columns(2),
            ]);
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
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Task Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();

                        return strlen($state) > 50 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('team.name')
                    ->label('Team')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color('primary')
                    ->placeholder('No team assigned'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Assigned To')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color('success')
                    ->placeholder('Unassigned'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('team_id')
                    ->label('Team')
                    ->relationship('team', 'name')
                    ->placeholder('All teams'),

                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Assigned User')
                    ->relationship('user', 'name')
                    ->placeholder('All users'),

                Tables\Filters\Filter::make('unassigned')
                    ->label('Unassigned Tasks')
                    ->query(fn (Builder $query): Builder => $query->whereNull('user_id'))
                    ->toggle(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('assign_team')
                        ->label('Assign to Team')
                        ->icon('heroicon-o-user-group')
                        ->form([
                            Forms\Components\Select::make('team_id')
                                ->label('Team')
                                ->relationship('team', 'name')
                                ->required(),
                        ])
                        ->action(function (array $data, $records) {
                            foreach ($records as $record) {
                                $record->update(['team_id' => $data['team_id']]);
                            }
                        }),
                ]),
            ])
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
            'index' => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            'view' => Pages\ViewTask::route('/{record}'),
            'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }

    /**
     * Get the navigation badge (count of total tasks).
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    /**
     * Customize the navigation badge color.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        $count = static::getModel()::count();

        if ($count > 100) {
            return 'danger';
        } elseif ($count > 50) {
            return 'warning';
        }

        return 'primary';
    }
}
