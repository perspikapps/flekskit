<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\TaskResource\Pages;

use App\Filament\App\Resources\TaskResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit Task Page
 *
 * This page handles the editing of existing tasks with proper form validation and data persistence.
 * It follows Filament best practices by extending the base EditRecord class and
 * implementing the Single Responsibility Principle for task editing operations.
 *
 * @description Page for editing tasks in the admin panel
 */
class EditTask extends EditRecord
{
    /**
     * The resource this page belongs to.
     */
    protected static string $resource = TaskResource::class;

    /**
     * Get the header actions for this page.
     *
     * Provides quick access to view and delete actions directly from the edit view,
     * following the principle of providing intuitive user workflows.
     */
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('View Task')
                ->icon('heroicon-o-eye'),
            DeleteAction::make()
                ->label('Delete Task')
                ->icon('heroicon-o-trash'),
        ];
    }

    /**
     * Custom redirect after successful update.
     *
     * Redirects to the task list view after successful update,
     * providing better user experience and workflow continuity.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Customize the success notification message.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Task updated successfully';
    }
}
