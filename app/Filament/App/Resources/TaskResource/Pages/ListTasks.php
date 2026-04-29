<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\TaskResource\Pages;

use App\Filament\App\Resources\TaskResource;
use App\Filament\App\Widgets\AllTasksOverviewWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List Tasks Page
 *
 * This page handles the listing of tasks with proper filtering, searching, and bulk actions.
 * It follows Filament best practices by extending the base ListRecords class and
 * implementing the Single Responsibility Principle for task listing operations.
 *
 * @description Page for listing and managing tasks in the admin panel
 */
class ListTasks extends ListRecords
{
    /**
     * The resource this page belongs to.
     */
    protected static string $resource = TaskResource::class;

    /**
     * Get the header actions for this page.
     *
     * Provides quick access to create new tasks directly from the list view,
     * following the principle of providing intuitive user workflows.
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Task')
                ->icon('heroicon-o-plus'),
        ];
    }

    /**
     * Get the header widgets for this page.
     *
     * Displays task statistics widget.
     */
    protected function getHeaderWidgets(): array
    {
        return [
            AllTasksOverviewWidget::class,
        ];
    }

    /**
     * Get the footer widgets for this page.
     *
     * No footer widgets needed.
     */
    protected function getFooterWidgets(): array
    {
        return [];
    }
}
