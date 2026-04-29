<?php

declare(strict_types=1);

namespace Modules\Skedulr\Filament\Resources\TaskResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Skedulr\Filament\Resources\TaskResource;

/**
 * View Task Page
 *
 * @description Page for viewing Skedulr task details
 */
class ViewTask extends ViewRecord
{
    protected static string $resource = TaskResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $infolist
            ->schema([
                Section::make('Task Information')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Task Name')
                                    ->weight('bold'),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge(),

                                TextEntry::make('description')
                                    ->label('Description')
                                    ->columnSpan(2),

                                TextEntry::make('notes')
                                    ->label('Notes')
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

                                TextEntry::make('estimated_duration_minutes')
                                    ->label('Duration')
                                    ->formatStateUsing(static fn (?int $state): string => $state ? "{$state} minutes" : 'Not set'),

                                TextEntry::make('progress_percentage')
                                    ->label('Progress')
                                    ->formatStateUsing(static fn (int $state): string => "{$state}%"),
                            ]),
                    ]),

                Section::make('Properties')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('task_type')
                                    ->label('Type')
                                    ->badge(),

                                TextEntry::make('priority')
                                    ->label('Priority')
                                    ->badge(),

                                TextEntry::make('category')
                                    ->label('Category')
                                    ->placeholder('No category'),
                            ]),
                    ]),

                Section::make('Dependencies')
                    ->schema([
                        TextEntry::make('dependsOnTask.parentTask.name')
                            ->label('Depends On')
                            ->placeholder('No dependencies'),

                        TextEntry::make('dependentTasks')
                            ->label('Blocking Tasks')
                            ->formatStateUsing(static function ($state) {
                                if ($state->isEmpty()) {
                                    return 'Not blocking any tasks';
                                }

                                return $state->map(static fn ($task) => $task->parentTask?->name ?? "Task #{$task->id}")->join(', ');
                            }),
                    ]),

                Section::make('Metadata')
                    ->schema([
                        TextEntry::make('tags')
                            ->label('Tags')
                            ->formatStateUsing(static fn (?array $state): string => $state ? implode(', ', $state) : 'No tags'),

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
                ->action(function (): void {
                    $this->record->markAsCompleted();
                })
                ->requiresConfirmation(),

            Action::make('duplicate')
                ->label('Duplicate Task')
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->action(function () {
                    $newTask = $this->record->replicate();
                    $newTask->push();

                    return redirect()->to(static::getResource()::getUrl('edit', ['record' => $newTask]));
                }),
        ];
    }
}
