<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Widgets\AllTasksOverviewWidget;
use Filament\Pages\Page;

/**
 * Task Dashboard Page
 *
 * @description Comprehensive dashboard showing all task-related information and widgets
 */
class TaskDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string $view = 'filament.app.pages.task-dashboard';

    protected static ?string $navigationLabel = 'Task Dashboard';

    protected static ?string $title = 'Task Dashboard';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationGroup = 'Task Management';

    /**
     * Disable navigation for this page.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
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

    public function getActions(): array
    {
        $actions = [];

        // Add create task action for base tasks
        if (class_exists('App\Filament\App\Resources\TaskResource')) {
            $actions[] = \Filament\Actions\Action::make('create_base_task')
                ->label('New Base Task')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(\App\Filament\App\Resources\TaskResource::getUrl('create'));
        }

        // Add create Skedulr task action if available
        if (class_exists('Modules\Skedulr\Filament\Resources\TaskResource')) {
            $actions[] = \Filament\Actions\Action::make('create_skedulr_task')
                ->label('New Skedulr Task')
                ->icon('heroicon-o-calendar-days')
                ->color('info')
                ->url('Modules\Skedulr\Filament\Resources\TaskResource'::getUrl('create'));
        }

        return $actions;
    }
}
