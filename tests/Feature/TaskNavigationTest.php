<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Admin\Resources\TaskResource;
use Tests\TestCase;

/**
 * Tests for Task Navigation Organization
 *
 * @description Feature tests to verify task menus appear only in "Task Management" group
 */
class TaskNavigationTest extends TestCase
{
    /**
     * Test Admin Task Resource has correct navigation group.
     */
    public function test_admin_task_resource_has_task_management_navigation_group(): void
    {
        $navigationGroup = TaskResource::getNavigationGroup();

        $this->assertEquals('Task Management', $navigationGroup);
    }
}
