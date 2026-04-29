<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TaskResource\Pages\EditTask;
use App\Filament\Admin\Resources\TaskResource\Pages\ListTasks;
use App\Filament\Admin\Resources\TaskResource\Pages\ViewTask;
use App\Models\Task;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Admin Task Resource
 *
 * @description Admin resource for managing ALL tasks (including Skedulr tasks)
 */
class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Tasks';

    protected static ?string $modelLabel = 'Task';

    protected static ?string $pluralModelLabel = 'Tasks';

    protected static string|\UnitEnum|null $navigationGroup = 'Task Management';

    protected static ?int $navigationSort = 10;

    /**
     * Get navigation badge displaying total task count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    /**
     * Get all tasks without any filtering.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components(
                [
                    TextInput::make('name')
                        ->label('Task Name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),

                    Textarea::make('description')
                        ->label('Description')
                        ->columnSpan(2)
                        ->rows(3),

                    Select::make('user_id')
                        ->label('Assigned To')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    Select::make('team_id')
                        ->label('Team')
                        ->relationship('team', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                ]
            )
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(
                [
                    TextColumn::make('id')
                        ->label('ID')
                        ->sortable()
                        ->searchable(),

                    TextColumn::make('name')
                        ->label('Task Name')
                        ->searchable()
                        ->sortable()
                        ->limit(50)
                        ->tooltip(
                            static function (TextColumn $column): ?string {
                                $state = $column->getState();

                                return strlen($state) > 50 ? $state : null;
                            }
                        ),

                    TextColumn::make('description')
                        ->label('Description')
                        ->limit(100)
                        ->tooltip(
                            static function (TextColumn $column): ?string {
                                $state = $column->getState();

                                return strlen($state) > 100 ? $state : null;
                            }
                        )
                        ->placeholder('No description'),

                    TextColumn::make('user.name')
                        ->label('Assigned To')
                        ->searchable()
                        ->sortable()
                        ->placeholder('Unassigned'),

                    TextColumn::make('team.name')
                        ->label('Team')
                        ->searchable()
                        ->sortable()
                        ->placeholder('No team'),

                    TextColumn::make('created_at')
                        ->label('Created')
                        ->dateTime()
                        ->sortable(),

                    TextColumn::make('updated_at')
                        ->label('Updated')
                        ->dateTime()
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]
            )
            ->filters(
                [
                    SelectFilter::make('user_id')
                        ->label('Assigned To')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload(),

                    SelectFilter::make('team_id')
                        ->label('Team')
                        ->relationship('team', 'name')
                        ->searchable()
                        ->preload(),
                ]
            )
            ->recordActions(
                [
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),
                ]
            )
            ->toolbarActions(
                [
                    BulkActionGroup::make(
                        [
                            DeleteBulkAction::make(),
                        ]
                    ),
                ]
            )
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
            'view' => ViewTask::route('/{record}'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }
}
