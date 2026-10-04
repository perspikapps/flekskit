<?php

<<<<<<<< HEAD:modules/Skedulr/tests/Unit/TaskTest.php
namespace Modules\Skedulr\Tests\Unit;
========
namespace Modules\Skedulr\Tests\Feature;
>>>>>>>> origin/develop:modules/Skedulr/tests/Feature/SkedulrTaskModelTest.php

use App\Models\Task as BaseTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

/**
 * Skedulr Task Model Tests
 *
 * Tests for the Skedulr Task model including polymorphic relationships,
 * factory creation, and module-specific functionality.
 *
 * @description Tests for Skedulr Task model polymorphic relationships and functionality
 */
class SkedulrTaskModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Test Skedulr task can be created using factory.
     */
    public function test_skedulr_task_can_be_created_using_factory(): void
    {
        $task = Task::factory()->create();

        $this->assertInstanceOf(Task::class, $task);
        $this->assertDatabaseHas('skedulr_tasks', [
            'id' => $task->id,
            'title' => $task->title,
        ]);
    }

    /**
     * Test Skedulr task has correct table name.
     */
    public function test_skedulr_task_has_correct_table_name(): void
    {
        $task = new Task;
        $this->assertEquals('skedulr_tasks', $task->getTable());
    }

    /**
     * Test Skedulr task has fillable attributes.
     */
    public function test_skedulr_task_has_correct_fillable_attributes(): void
    {
        $task = new Task;
        $expectedFillable = [
            'title',
            'notes',
            'owner_id',
            'assigned_to',
            'start_date',
            'end_date',
            'min_start_date',
            'max_start_date',
            'min_end_date',
            'max_end_date',
            'estimated_duration_minutes',
            'depends_on_task_id',
            'task_type',
            'status',
            'priority',
            'category',
            'tags',
            'progress_percentage',
            'completed_at',
            'recurrence_rules',
            'recurrence_end',
            'ics_uid',
            'last_email_sent',
            'email_participants',
            'metadata',
        ];

        $this->assertEquals($expectedFillable, $task->getFillable());
    }

    /**
     * Test Skedulr task has polymorphic relationship to base task.
     */
    public function test_skedulr_task_has_base_task_relationship(): void
    {
        $skedulrTask = Task::factory()->create();

        $this->assertTrue(method_exists($skedulrTask, 'baseTask'));

        // Initially no relationship
        $this->assertNull($skedulrTask->baseTask);
    }

    /**
     * Test Skedulr task can be linked to base task.
     */
    public function test_skedulr_task_can_be_linked_to_base_task(): void
    {
        $skedulrTask = Task::factory()->create();

        // Create base task with polymorphic relationship
        $baseTask = BaseTask::factory()->create([
            'name' => 'Base task for '.$skedulrTask->title,
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => Task::class,
        ]);

        // Refresh the relationship
        $skedulrTask->refresh();

        $this->assertInstanceOf(BaseTask::class, $skedulrTask->baseTask);
        $this->assertEquals($baseTask->id, $skedulrTask->baseTask->id);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable_id);
        $this->assertEquals(Task::class, $baseTask->taskable_type);
    }

    /**
     * Test Skedulr task belongs to owner.
     */
    public function test_skedulr_task_belongs_to_owner(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['owner_id' => $user->id]);

        $this->assertInstanceOf(User::class, $task->owner);
        $this->assertEquals($user->id, $task->owner->id);
    }

    /**
     * Test Skedulr task can be assigned to user.
     */
    public function test_skedulr_task_can_be_assigned_to_user(): void
    {
        $assignee = User::factory()->create();
        $task = Task::factory()->create(['assigned_to' => $assignee->id]);

        $this->assertInstanceOf(User::class, $task->assignedUser);
        $this->assertEquals($assignee->id, $task->assignedUser->id);
    }

    /**
     * Test Skedulr task can have dependencies.
     */
    public function test_skedulr_task_can_have_dependencies(): void
    {
        $parentTask = Task::factory()->create();
        $dependentTask = Task::factory()->create(['depends_on_task_id' => $parentTask->id]);

        $this->assertInstanceOf(Task::class, $dependentTask->dependsOnTask);
        $this->assertEquals($parentTask->id, $dependentTask->dependsOnTask->id);

        $this->assertTrue($parentTask->dependentTasks->contains($dependentTask));
    }

    /**
     * Test Skedulr task constants are defined correctly.
     */
    public function test_skedulr_task_constants_are_defined(): void
    {
        // Task type constants
        $this->assertEquals('normal', Task::TASK_TYPE_NORMAL);
        $this->assertEquals('start_point', Task::TASK_TYPE_START_POINT);
        $this->assertEquals('end_point', Task::TASK_TYPE_END_POINT);
        $this->assertEquals('milestone', Task::TASK_TYPE_MILESTONE);
        $this->assertEquals('recurring', Task::TASK_TYPE_RECURRING);

        // Status constants
        $this->assertEquals('draft', Task::STATUS_DRAFT);
        $this->assertEquals('pending', Task::STATUS_PENDING);
        $this->assertEquals('accepted', Task::STATUS_ACCEPTED);
        $this->assertEquals('in_progress', Task::STATUS_IN_PROGRESS);
        $this->assertEquals('completed', Task::STATUS_COMPLETED);
        $this->assertEquals('cancelled', Task::STATUS_CANCELLED);
        $this->assertEquals('refused', Task::STATUS_REFUSED);
        $this->assertEquals('on_hold', Task::STATUS_ON_HOLD);

        // Priority constants
        $this->assertEquals('low', Task::PRIORITY_LOW);
        $this->assertEquals('normal', Task::PRIORITY_NORMAL);
        $this->assertEquals('high', Task::PRIORITY_HIGH);
        $this->assertEquals('urgent', Task::PRIORITY_URGENT);
    }

    /**
     * Test Skedulr task factory states work correctly.
     */
    public function test_skedulr_task_factory_states(): void
    {
        $completedTask = Task::factory()->completed()->create();
        $this->assertEquals(Task::STATUS_COMPLETED, $completedTask->status);
        $this->assertEquals(100, $completedTask->progress_percentage);
        $this->assertNotNull($completedTask->completed_at);

        $inProgressTask = Task::factory()->inProgress()->create();
        $this->assertEquals(Task::STATUS_IN_PROGRESS, $inProgressTask->status);
        $this->assertGreaterThan(0, $inProgressTask->progress_percentage);
        $this->assertLessThan(100, $inProgressTask->progress_percentage);

        $pendingTask = Task::factory()->pending()->create();
        $this->assertEquals(Task::STATUS_PENDING, $pendingTask->status);
        $this->assertEquals(0, $pendingTask->progress_percentage);

        $highPriorityTask = Task::factory()->highPriority()->create();
        $this->assertEquals(Task::PRIORITY_HIGH, $highPriorityTask->priority);

        $urgentTask = Task::factory()->urgentPriority()->create();
        $this->assertEquals(Task::PRIORITY_URGENT, $urgentTask->priority);

        $recurringTask = Task::factory()->recurring()->create();
        $this->assertEquals(Task::TASK_TYPE_RECURRING, $recurringTask->task_type);
        $this->assertNotNull($recurringTask->recurrence_rules);
        $this->assertNotNull($recurringTask->recurrence_end);
    }

    /**
     * Test Skedulr task attributes are cast correctly.
     */
    public function test_skedulr_task_attributes_are_cast_correctly(): void
    {
        $task = Task::factory()->create([
            'start_date' => '2025-01-15 10:00:00',
            'end_date' => '2025-01-15 12:00:00',
            'tags' => ['important', 'urgent'],
            'progress_percentage' => 50,
        ]);

        $this->assertInstanceOf(Carbon::class, $task->start_date);
        $this->assertInstanceOf(Carbon::class, $task->end_date);
        $this->assertIsArray($task->tags);
        $this->assertEquals(['important', 'urgent'], $task->tags);
        $this->assertIsInt($task->progress_percentage);
        $this->assertEquals(50, $task->progress_percentage);
    }

    /**
     * Test Skedulr task helper methods.
     */
    public function test_skedulr_task_helper_methods(): void
    {
        // Test isCompleted method
        $completedTask = Task::factory()->completed()->create();
        $this->assertTrue($completedTask->isCompleted());

        $inProgressTask = Task::factory()->inProgress()->create();
        $this->assertFalse($inProgressTask->isCompleted());

        // Test isOverdue method (create overdue task)
        $overdueTask = Task::factory()->create([
            'end_date' => now()->subDay(),
            'status' => Task::STATUS_IN_PROGRESS,
        ]);
        $this->assertTrue($overdueTask->isOverdue());

        // Test not overdue when completed
        $completedOverdueTask = Task::factory()->create([
            'end_date' => now()->subDay(),
            'status' => Task::STATUS_COMPLETED,
        ]);
        $this->assertFalse($completedOverdueTask->isOverdue());
    }

    /**
     * Test Skedulr task can be updated.
     */
    public function test_skedulr_task_can_be_updated(): void
    {
        $task = Task::factory()->create(['title' => 'Original Title']);

        $task->update(['title' => 'Updated Title']);

        $this->assertEquals('Updated Title', $task->fresh()->title);
        $this->assertDatabaseHas('skedulr_tasks', [
            'id' => $task->id,
            'title' => 'Updated Title',
        ]);
    }

    /**
     * Test Skedulr task uses soft deletes.
     */
    public function test_skedulr_task_uses_soft_deletes(): void
    {
        $task = Task::factory()->create();
        $taskId = $task->id;

        $task->delete();

        // Task should be soft deleted (still in database but deleted_at is set)
        $this->assertDatabaseHas('skedulr_tasks', ['id' => $taskId]);
        $this->assertNotNull($task->fresh()->deleted_at);

        // Task should not be found in normal queries
        $this->assertNull(Task::find($taskId));

        // Task should be found when including trashed
        $this->assertNotNull(Task::withTrashed()->find($taskId));
    }
}
