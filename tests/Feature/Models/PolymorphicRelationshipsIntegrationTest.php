<?php

namespace Tests\Feature\Models;

use App\Models\Task as BaseTask;
use App\Models\User as BaseUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Models\Task as SkedulrTask;
use Modules\SynoPkgHub\Models\SynoPkgHubUser;
use Tests\TestCase;

/**
 * Polymorphic Relationships Integration Tests
 *
 * Tests for the complete polymorphic relationship flow between base models
 * and their modular extensions.
 *
 * @description Integration tests for polymorphic relationships replacing STI
 */
class PolymorphicRelationshipsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Test complete user polymorphic relationship flow.
     */
    public function test_complete_user_polymorphic_relationship_flow(): void
    {
        // 1. Create a SynoPkgHub user
        $synoPkgUser = SynoPkgHubUser::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@synopkg.com',
        ]);

        // 2. Create a base user linked to the SynoPkg user
        $baseUser = BaseUser::factory()->create([
            'name' => $synoPkgUser->name,
            'email' => $synoPkgUser->email,
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        // 3. Verify the relationships work both ways
        $this->assertInstanceOf(SynoPkgHubUser::class, $baseUser->userable);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable->id);

        $this->assertInstanceOf(BaseUser::class, $synoPkgUser->baseUser);
        $this->assertEquals($baseUser->id, $synoPkgUser->baseUser->id);

        // 4. Verify data consistency
        $this->assertEquals($synoPkgUser->name, $baseUser->userable->name);
        $this->assertEquals($synoPkgUser->email, $baseUser->userable->email);
    }

    /**
     * Test complete task polymorphic relationship flow.
     */
    public function test_complete_task_polymorphic_relationship_flow(): void
    {
        // 1. Create a Skedulr task
        $skedulrTask = SkedulrTask::factory()->create([
            'title' => 'Complete Project Planning',
            'description' => 'Finish the project planning phase',
        ]);

        // 2. Create a base task linked to the Skedulr task
        $baseTask = BaseTask::factory()->create([
            'name' => $skedulrTask->title,
            'description' => $skedulrTask->description,
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        // 3. Verify the relationships work both ways
        $this->assertInstanceOf(SkedulrTask::class, $baseTask->taskable);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable->id);

        $this->assertInstanceOf(BaseTask::class, $skedulrTask->baseTask);
        $this->assertEquals($baseTask->id, $skedulrTask->baseTask->id);

        // 4. Verify data consistency
        $this->assertEquals($skedulrTask->title, $baseTask->name);
        $this->assertEquals($skedulrTask->description, $baseTask->description);
    }

    /**
     * Test mixed polymorphic relationships scenario.
     */
    public function test_mixed_polymorphic_relationships_scenario(): void
    {
        // Create SynoPkg user with base user
        $synoPkgUser = SynoPkgHubUser::factory()->create();
        $baseUser = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        // Create Skedulr task with base task
        $skedulrTask = SkedulrTask::factory()->create([
            'owner_id' => $baseUser->id,
        ]);
        $baseTask = BaseTask::factory()->create([
            'user_id' => $baseUser->id,
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        // Verify all relationships work together
        $this->assertEquals($baseUser->id, $skedulrTask->owner_id);
        $this->assertEquals($baseUser->id, $baseTask->user_id);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable_id);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable_id);

        // Test traversing through relationships
        $this->assertEquals($synoPkgUser->id, $baseTask->user->userable->id);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable->id);
    }

    /**
     * Test polymorphic relationships with multiple extended models.
     */
    public function test_multiple_extended_models_of_same_type(): void
    {
        // Create multiple SynoPkg users
        $synoPkgUser1 = SynoPkgHubUser::factory()->create(['name' => 'User 1']);
        $synoPkgUser2 = SynoPkgHubUser::factory()->create(['name' => 'User 2']);

        // Create base users for each
        $baseUser1 = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser1->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);
        $baseUser2 = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser2->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        // Create multiple Skedulr tasks
        $skedulrTask1 = SkedulrTask::factory()->create(['title' => 'Task 1']);
        $skedulrTask2 = SkedulrTask::factory()->create(['title' => 'Task 2']);

        // Create base tasks for each
        $baseTask1 = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask1->id,
            'taskable_type' => SkedulrTask::class,
        ]);
        $baseTask2 = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask2->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        // Verify all relationships are independent and correct
        $this->assertEquals($synoPkgUser1->id, $baseUser1->userable->id);
        $this->assertEquals($synoPkgUser2->id, $baseUser2->userable->id);
        $this->assertEquals($skedulrTask1->id, $baseTask1->taskable->id);
        $this->assertEquals($skedulrTask2->id, $baseTask2->taskable->id);

        // Verify no cross-contamination
        $this->assertNotEquals($synoPkgUser1->id, $baseUser2->userable->id);
        $this->assertNotEquals($skedulrTask1->id, $baseTask2->taskable->id);
    }

    /**
     * Test orphaned base models (without polymorphic relationships).
     */
    public function test_orphaned_base_models_without_polymorphic_relationships(): void
    {
        // Create base user without polymorphic relationship
        $orphanedUser = BaseUser::factory()->create([
            'userable_id' => null,
            'userable_type' => null,
        ]);

        // Create base task without polymorphic relationship
        $orphanedTask = BaseTask::factory()->create([
            'taskable_id' => null,
            'taskable_type' => null,
        ]);

        // Verify they exist and work independently
        $this->assertNull($orphanedUser->userable);
        $this->assertNull($orphanedTask->taskable);

        $this->assertDatabaseHas('users', ['id' => $orphanedUser->id]);
        $this->assertDatabaseHas('tasks', ['id' => $orphanedTask->id]);
    }

    /**
     * Test polymorphic relationship deletion cascade.
     */
    public function test_polymorphic_relationship_deletion_behavior(): void
    {
        // Create linked models
        $synoPkgUser = SynoPkgHubUser::factory()->create();
        $baseUser = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        $skedulrTask = SkedulrTask::factory()->create();
        $baseTask = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        // Delete extended models
        $synoPkgUserId = $synoPkgUser->id;
        $skedulrTaskId = $skedulrTask->id;

        $synoPkgUser->delete();
        $skedulrTask->delete(); // This should be soft delete

        // Verify extended models are deleted
        $this->assertDatabaseMissing('synopkg_users', ['id' => $synoPkgUserId]);

        // Skedulr task should be soft deleted
        $this->assertDatabaseHas('skedulr_tasks', ['id' => $skedulrTaskId]);
        $this->assertNotNull(SkedulrTask::withTrashed()->find($skedulrTaskId)->deleted_at);

        // Base models should still exist but with broken relationships
        $this->assertDatabaseHas('users', ['id' => $baseUser->id]);
        $this->assertDatabaseHas('tasks', ['id' => $baseTask->id]);

        // Relationships should return null
        $this->assertNull($baseUser->fresh()->userable);
        $this->assertNull($baseTask->fresh()->taskable);
    }

    /**
     * Test querying base models by polymorphic type.
     */
    public function test_querying_base_models_by_polymorphic_type(): void
    {
        // Create mixed relationships
        $synoPkgUser = SynoPkgHubUser::factory()->create();
        $baseUserWithSynoPkg = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        $orphanedUser = BaseUser::factory()->create([
            'userable_id' => null,
            'userable_type' => null,
        ]);

        $skedulrTask = SkedulrTask::factory()->create();
        $baseTaskWithSkedulr = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $orphanedTask = BaseTask::factory()->create([
            'taskable_id' => null,
            'taskable_type' => null,
        ]);

        // Query users by polymorphic type
        $synoPkgUsers = BaseUser::where('userable_type', SynoPkgHubUser::class)->get();
        $this->assertCount(1, $synoPkgUsers);
        $this->assertEquals($baseUserWithSynoPkg->id, $synoPkgUsers->first()->id);

        $orphanedUsers = BaseUser::whereNull('userable_type')->get();
        $this->assertCount(1, $orphanedUsers);
        $this->assertEquals($orphanedUser->id, $orphanedUsers->first()->id);

        // Query tasks by polymorphic type
        $skedulrTasks = BaseTask::where('taskable_type', SkedulrTask::class)->get();
        $this->assertCount(1, $skedulrTasks);
        $this->assertEquals($baseTaskWithSkedulr->id, $skedulrTasks->first()->id);

        $orphanedTasks = BaseTask::whereNull('taskable_type')->get();
        $this->assertCount(1, $orphanedTasks);
        $this->assertEquals($orphanedTask->id, $orphanedTasks->first()->id);
    }

    /**
     * Test polymorphic relationship data integrity constraints.
     */
    public function test_polymorphic_relationship_data_integrity(): void
    {
        // Test that polymorphic IDs and types must be consistent
        $synoPkgUser = SynoPkgHubUser::factory()->create();
        $skedulrTask = SkedulrTask::factory()->create();

        // Create base user with correct polymorphic relationship
        $baseUser = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        // Create base task with correct polymorphic relationship
        $baseTask = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        // Verify correct relationships
        $this->assertInstanceOf(SynoPkgHubUser::class, $baseUser->userable);
        $this->assertInstanceOf(SkedulrTask::class, $baseTask->taskable);

        // Test that mismatched polymorphic type returns null
        $baseUser->update(['userable_type' => 'NonExistentClass']);
        $this->assertNull($baseUser->fresh()->userable);

        $baseTask->update(['taskable_type' => 'NonExistentClass']);
        $this->assertNull($baseTask->fresh()->taskable);
    }
}
