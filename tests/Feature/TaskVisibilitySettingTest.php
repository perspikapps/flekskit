<?php

namespace Tests\Feature;

use App\Actions\Settings\GetTaskVisibilitySetting;
use App\Actions\Settings\UpdateTaskVisibilitySetting;
use App\Filament\App\Resources\TaskResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the admin-controlled task visibility setting.
 *
 * @description Feature tests verifying the Task feature can be shown or hidden on the app side.
 */
class TaskVisibilitySettingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tasks are visible by default when no setting has been saved yet.
     */
    public function test_tasks_are_visible_by_default(): void
    {
        $this->assertTrue(app(GetTaskVisibilitySetting::class)->handle());
    }

    /**
     * Disabling the setting hides tasks, and re-enabling it shows them again.
     */
    public function test_admin_can_toggle_task_visibility(): void
    {
        app(UpdateTaskVisibilitySetting::class)->handle(false);
        $this->assertFalse(app(GetTaskVisibilitySetting::class)->handle());

        app(UpdateTaskVisibilitySetting::class)->handle(true);
        $this->assertTrue(app(GetTaskVisibilitySetting::class)->handle());
    }

    /**
     * The app-side Task resource is only registered in navigation when the setting is enabled.
     */
    public function test_task_resource_navigation_respects_the_setting(): void
    {
        app(UpdateTaskVisibilitySetting::class)->handle(true);
        $this->assertTrue(TaskResource::shouldRegisterNavigation());
        $this->assertTrue(TaskResource::canViewAny());

        app(UpdateTaskVisibilitySetting::class)->handle(false);
        $this->assertFalse(TaskResource::shouldRegisterNavigation());
        $this->assertFalse(TaskResource::canViewAny());
    }
}
