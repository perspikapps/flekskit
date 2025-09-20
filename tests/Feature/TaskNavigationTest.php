<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Tests for Task Navigation Organization
 *
 * @package Tests\Feature
 * @description Feature tests to verify task menus appear only in "Task Management" group
 */
class TaskNavigationTest extends TestCase
{
    /**
     * Test Admin Task Resource has correct navigation group.
     *
     * @return void
     */
    public function test_admin_task_resource_has_task_management_navigation_group(): void
    {
        $navigationGroup = \App\Filament\Admin\Resources\TaskResource::getNavigationGroup();
        
        $this->assertEquals('Task Management', $navigationGroup);
    }
}