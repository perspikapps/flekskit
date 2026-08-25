<?php

namespace App\Filament\Admin\Pages;

use App\Actions\Settings\GetTaskVisibilitySetting;
use App\Actions\Settings\UpdateTaskVisibilitySetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

/**
 * General Settings Page
 *
 * @description Allows administrators to manage global, app-wide settings such as whether
 * the Task feature is shown to users on the app side.
 */
class GeneralSettings extends Page
{
    /**
     * The navigation icon for this page.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    /**
     * The navigation label for this page.
     */
    protected static ?string $navigationLabel = 'Settings';

    /**
     * The page title.
     */
    protected static ?string $title = 'General Settings';

    /**
     * The Blade view for this page.
     */
    protected string $view = 'filament-panels::pages.page';

    /**
     * Whether tasks are visible to users on the app side.
     */
    public bool $tasks_visible_to_users = true;

    /**
     * Populate the form with the current settings when the page mounts.
     */
    public function mount(GetTaskVisibilitySetting $getTaskVisibilitySetting): void
    {
        $this->tasks_visible_to_users = $getTaskVisibilitySetting->handle();
    }

    /**
     * Define the form schema for the settings page.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('tasks_visible_to_users')
                    ->label('Show tasks to users')
                    ->helperText('When disabled, the Task feature is hidden from the app side for all users.')
                    ->live(),
            ]);
    }

    /**
     * Persist the settings and show a success notification.
     */
    public function save(UpdateTaskVisibilitySetting $updateTaskVisibilitySetting): void
    {
        $updateTaskVisibilitySetting->handle($this->tasks_visible_to_users);

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }

    /**
     * Define the header actions for the settings page.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->action('save'),
        ];
    }
}
