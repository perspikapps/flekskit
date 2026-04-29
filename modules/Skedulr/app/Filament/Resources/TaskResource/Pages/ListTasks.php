<?php

declare(strict_types=1);

namespace Modules\Skedulr\Filament\Resources\TaskResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Filament\Widgets\TaskStatsWidget;

/**
 * List Tasks Page
 *
 * @description Page for listing and managing Skedulr tasks
 */
class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TaskStatsWidget::class,
        ];
    }
}
