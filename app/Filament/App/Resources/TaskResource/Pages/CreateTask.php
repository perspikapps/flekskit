<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\TaskResource\Pages;

use App\Filament\App\Resources\TaskResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create Task Page
 *
 * This page handles the creation of new tasks with proper form validation and data persistence.
 * It follows Filament best practices by extending the base CreateRecord class and
 * implementing the Single Responsibility Principle for task creation operations.
 *
 * @description Page for creating new tasks in the admin panel
 */
class CreateTask extends CreateRecord
{
    /**
     * The resource this page belongs to.
     */
    protected static string $resource = TaskResource::class;

    /**
     * Custom redirect after successful creation.
     *
     * Redirects to the task list view after successful creation,
     * providing better user experience and workflow continuity.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Customize the success notification message.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Task created successfully';
    }
}
