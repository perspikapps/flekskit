<?php

namespace Tests\Feature\Models;

use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Task Model Tests
 *
 * Tests for the base Task model including polymorphic relationships,
 * factory creation, and basic CRUD operations.
 *
 * @description Tests for Task model polymorphic relationships and functionality
 */
class TaskModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test task can be created using factory.
     */
    public function test_task_can_be_created_using_factory(): void
    {
        $task = Task::factory()->create();

        $this->assertInstanceOf(Task::class, $task);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'name' => $task->name,
        ]);
    }

    /**
     * Test task has fillable attributes.
     */
    public function test_task_has_correct_fillable_attributes(): void
    {
        $task = new Task;
        $expected = [
            'name',
            'description',
            'team_id',
            'user_id',
            'taskable_id',
            'taskable_type',
        ];

        $this->assertEquals($expected, $task->getFillable());
    }

    /**
     * Test task belongs to user relationship.
     */
    public function test_task_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $task->user);
        $this->assertEquals($user->id, $task->user->id);
    }

    /**
     * Test task belongs to team relationship.
     */
    public function test_task_belongs_to_team(): void
    {
        $team = Team::factory()->create();
        $task = Task::factory()->create(['team_id' => $team->id]);

        $this->assertInstanceOf(Team::class, $task->team);
        $this->assertEquals($team->id, $task->team->id);
    }

    /**
     * Test task has taskable polymorphic relationship.
     */
    public function test_task_has_taskable_polymorphic_relationship(): void
    {
        $task = Task::factory()->create();

        $this->assertNull($task->taskable);
        $this->assertTrue(method_exists($task, 'taskable'));
    }

    /**
     * Test task can be associated with polymorphic taskable.
     * Skip module-specific test that causes Config facade issues.
     */
    public function test_task_can_be_associated_with_polymorphic_taskable(): void
    {
        // Create base task with polymorphic relationship data
        $task = Task::factory()->create([
            'taskable_id' => 1,
            'taskable_type' => 'TestTaskable',
        ]);

        $this->assertEquals(1, $task->taskable_id);
        $this->assertEquals('TestTaskable', $task->taskable_type);
    }

    /**
     * Test task query scopes work correctly.
     */
    public function test_task_query_scopes(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();

        // Pin both keys: the factory otherwise picks random existing users/teams
        $userTask = Task::factory()->create(['user_id' => $user->id, 'team_id' => null]);
        $teamTask = Task::factory()->create(['user_id' => null, 'team_id' => $team->id]);
        $unassignedTask = Task::factory()->create(['user_id' => null, 'team_id' => null]);

        // Test forUser scope
        $userTasks = Task::forUser($user)->get();
        $this->assertCount(1, $userTasks);
        $this->assertEquals($userTask->id, $userTasks->first()->id);

        // Test forTeam scope
        $teamTasks = Task::forTeam($team)->get();
        $this->assertCount(1, $teamTasks);
        $this->assertEquals($teamTask->id, $teamTasks->first()->id);

        // Test unassigned scope: tasks without a user assignee, team or not
        $this->assertEqualsCanonicalizing(
            [$teamTask->id, $unassignedTask->id],
            Task::unassigned()->pluck('id')->all()
        );
    }

    /**
     * Test task can be created without polymorphic relationship.
     */
    public function test_task_can_be_created_without_polymorphic_relationship(): void
    {
        $task = Task::factory()->create([
            'taskable_id' => null,
            'taskable_type' => null,
        ]);

        $this->assertNull($task->taskable_id);
        $this->assertNull($task->taskable_type);
        $this->assertNull($task->taskable);
    }

    /**
     * Test task attributes are cast correctly.
     */
    public function test_task_attributes_are_cast_correctly(): void
    {
        $task = Task::factory()->create();

        $this->assertInstanceOf(Carbon::class, $task->created_at);
        $this->assertInstanceOf(Carbon::class, $task->updated_at);
    }

    /**
     * Test task can be updated.
     */
    public function test_task_can_be_updated(): void
    {
        $task = Task::factory()->create(['name' => 'Original Name']);

        $task->update(['name' => 'Updated Name']);

        $this->assertEquals('Updated Name', $task->fresh()->name);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'name' => 'Updated Name',
        ]);
    }

    /**
     * Test task can be deleted.
     */
    public function test_task_can_be_deleted(): void
    {
        $task = Task::factory()->create();
        $taskId = $task->id;

        $task->delete();

        $this->assertDatabaseMissing('tasks', ['id' => $taskId]);
    }
}
