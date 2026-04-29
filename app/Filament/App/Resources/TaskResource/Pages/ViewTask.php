<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\TaskResource\Pages;

use App\Filament\App\Resources\TaskResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * View Task Page
 *
 * This page handles the detailed view of a task with all its information and relationships.
 * It follows Filament best practices by extending the base ViewRecord class and
 * implementing the Single Responsibility Principle for task viewing operations.
 *
 * @description Page for viewing task details in the admin panel
 */
class ViewTask extends ViewRecord
{
    /**
     * The resource this page belongs to.
     */
    protected static string $resource = TaskResource::class;

    /**
     * Get the header actions for this page.
     *
     * Provides quick access to edit and delete actions directly from the view,
     * following the principle of providing intuitive user workflows.
     */
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Task')
                ->icon('heroicon-o-pencil'),
            DeleteAction::make()
                ->label('Delete Task')
                ->icon('heroicon-o-trash'),
        ];
    }
}
