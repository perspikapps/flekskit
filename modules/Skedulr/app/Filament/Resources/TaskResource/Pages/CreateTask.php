<?php

namespace Modules\Skedulr\Filament\Resources\TaskResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Modules\Skedulr\Actions\RepeatTask;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;

/**
 * Create Task Page
 *
 * @description Page for creating new Skedulr tasks
 */
class CreateTask extends CreateRecord
{
    protected static string $resource = TaskResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Ensure owner_id is set to current user if not provided
        if (empty($data['owner_id'])) {
            $data['owner_id'] = Auth::id();
        }

        TaskResource::validatePlan(new Task($data));

        return $data;
    }

    protected function afterCreate(): void
    {
        // Generate ICS UID after task creation
        $this->record->generateIcsUid();
        app(RepeatTask::class)->handle($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
