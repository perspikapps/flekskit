<?php

namespace Modules\Skedulr\Filament\Resources\TaskResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Skedulr\Actions\RepeatTask;
use Modules\Skedulr\Filament\Resources\TaskResource;

/**
 * Edit Task Page
 *
 * @description Page for editing Skedulr tasks
 */
class EditTask extends EditRecord
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),

            Action::make('mark_completed')
                ->label('Mark Completed')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => ! $this->record->isCompleted())
                ->action(function () {
                    TaskResource::complete([$this->record]);
                    $this->refreshFormData(['status', 'progress_percentage', 'completed_at', 'recurrence_rules', 'recurrence_end']);
                })
                ->requiresConfirmation(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        TaskResource::validatePlan((clone $this->record)->fill($data));

        return $data;
    }

    protected function afterSave(): void
    {
        // The status can be set to completed in the form too
        app(RepeatTask::class)->handle($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
