<?php

namespace Modules\Skedulr\Filament\Resources\TaskResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Skedulr\Actions\DuplicateTask;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;

/**
 * View Task Page
 *
 * @description Page for viewing Skedulr task details
 */
class ViewTask extends ViewRecord
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),

            Action::make('mark_completed')
                ->label('Mark Completed')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => ! $this->record->isCompleted())
                ->action(function () {
                    TaskResource::complete([$this->record]);
                })
                ->requiresConfirmation(),

            Action::make('duplicate')
                ->label('Duplicate Task')
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->action(function () {
                    $newTask = app(DuplicateTask::class)->handle($this->record);

                    return redirect()->to(static::getResource()::getUrl('edit', ['record' => $newTask]));
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Task Information')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('title')
                                    ->label('Task Name')
                                    ->weight('bold'),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => Task::getStatuses()[$state] ?? $state)
                                    ->color(TaskResource::statusColor(...)),

                                TextEntry::make('notes')
                                    ->label('Notes')
                                    ->placeholder('No notes')
                                    ->columnSpan(2),
                            ]),
                    ]),

                Section::make('Assignment & Ownership')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('owner.name')
                                    ->label('Owner'),

                                TextEntry::make('assignedUser.name')
                                    ->label('Assigned To')
                                    ->placeholder('Unassigned'),
                            ]),
                    ]),

                Section::make('Schedule & Timeline')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('start_date')
                                    ->label('Start Date')
                                    ->dateTime(),

                                TextEntry::make('end_date')
                                    ->label('End Date')
                                    ->dateTime(),

                                TextEntry::make('recurrence_rules.freq')
                                    ->label('Repeats')
                                    ->formatStateUsing(fn (string $state): string => Task::getRepeats()[$state] ?? $state)
                                    ->placeholder('Does not repeat'),

                                TextEntry::make('recurrence_end')
                                    ->label('Repeats Until')
                                    ->date()
                                    ->placeholder('No end'),

                                TextEntry::make('estimated_duration_minutes')
                                    ->label('Duration')
                                    ->suffix(' minutes')
                                    ->placeholder('Not set'),

                                TextEntry::make('progress_percentage')
                                    ->label('Progress')
                                    ->formatStateUsing(fn (int $state): string => "{$state}%"),
                            ]),
                    ]),

                Section::make('Properties')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('task_type')
                                    ->label('Type')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => Task::getTaskTypes()[$state] ?? $state)
                                    ->color(TaskResource::typeColor(...)),

                                TextEntry::make('priority')
                                    ->label('Priority')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => Task::getPriorities()[$state] ?? $state)
                                    ->color(TaskResource::priorityColor(...)),

                                TextEntry::make('category')
                                    ->label('Category')
                                    ->placeholder('No category'),
                            ]),
                    ]),

                Section::make('Dependencies')
                    ->schema([
                        TextEntry::make('dependsOnTask.title')
                            ->label('Depends On')
                            ->placeholder('No dependencies'),

                        TextEntry::make('dependentTasks.title')
                            ->label('Blocking Tasks')
                            ->placeholder('Not blocking any tasks'),
                    ]),

                Section::make('Metadata')
                    ->schema([
                        TextEntry::make('tags')
                            ->label('Tags')
                            ->badge()
                            ->placeholder('No tags'),

                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime(),

                        TextEntry::make('updated_at')
                            ->label('Last Updated')
                            ->dateTime(),

                        TextEntry::make('completed_at')
                            ->label('Completed')
                            ->dateTime()
                            ->placeholder('Not completed'),
                    ]),
            ]);
    }
}
