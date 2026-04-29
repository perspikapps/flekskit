<?php

declare(strict_types=1);

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\TaskResource;
use App\Filament\App\Widgets\AllTasksOverviewWidget;
use Filament\Actions\Action;
use Filament\Pages\Page;

/**
 * Task Dashboard Page
 *
 * @description Comprehensive dashboard showing all task-related information and widgets
 */
class TaskDashboard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected string $view = 'filament.app.pages.task-dashboard';

    protected static ?string $navigationLabel = 'Task Dashboard';

    protected static ?string $title = 'Task Dashboard';

    protected static ?int $navigationSort = 10;

    protected static string|\UnitEnum|null $navigationGroup = 'Task Management';

    /**
     * Disable navigation for this page.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function getActions(): array
    {
        $actions = [];

        // Add create task action for base tasks
        if (class_exists('App\Filament\App\Resources\TaskResource')) {
            $actions[] = Action::make('create_base_task')
                ->label('New Base Task')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(TaskResource::getUrl('create'));
        }

        // Add create Skedulr task action if available
        if (class_exists('Modules\Skedulr\Filament\Resources\TaskResource')) {
            $actions[] = Action::make('create_skedulr_task')
                ->label('New Skedulr Task')
                ->icon('heroicon-o-calendar-days')
                ->color('info')
                ->url(\Modules\Skedulr\Filament\Resources\TaskResource::getUrl('create'));
        }

        return $actions;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            AllTasksOverviewWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [];
    }
}
