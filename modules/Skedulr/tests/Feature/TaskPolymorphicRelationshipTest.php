<?php

namespace Modules\Skedulr\Tests\Feature;

use App\Models\Task as BaseTask;
use App\Models\User as BaseUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Models\Task as SkedulrTask;
use Tests\TestCase;

/**
 * Skedulr Task polymorphic relationship tests.
 *
 * Covers the link between the core base task and its Skedulr extension.
 * Split out of the former cross-module PolymorphicRelationshipsIntegrationTest;
 * the owner scenario now uses a plain core user instead of a SynoPkgHub one.
 *
 * @description Integration tests for the base task <-> Skedulr task polymorphic relationship
 */
class TaskPolymorphicRelationshipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_complete_task_polymorphic_relationship_flow(): void
    {
        $skedulrTask = SkedulrTask::factory()->create([
            'title' => 'Complete Project Planning',
            'notes' => 'Finish the project planning phase',
        ]);

        $baseTask = BaseTask::factory()->create([
            'name' => $skedulrTask->title,
            'description' => $skedulrTask->notes,
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $this->assertInstanceOf(SkedulrTask::class, $baseTask->taskable);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable->id);

        $this->assertInstanceOf(BaseTask::class, $skedulrTask->baseTask);
        $this->assertEquals($baseTask->id, $skedulrTask->baseTask->id);

        $this->assertEquals($skedulrTask->title, $baseTask->name);
        $this->assertEquals($skedulrTask->notes, $baseTask->description);
    }

    public function test_task_owner_and_base_task_share_the_same_core_user(): void
    {
        $baseUser = BaseUser::factory()->create();

        $skedulrTask = SkedulrTask::factory()->create([
            'owner_id' => $baseUser->id,
        ]);
        $baseTask = BaseTask::factory()->create([
            'user_id' => $baseUser->id,
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $this->assertEquals($baseUser->id, $skedulrTask->owner_id);
        $this->assertEquals($baseUser->id, $baseTask->user_id);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable_id);

        $this->assertEquals($baseUser->id, $baseTask->user->id);
        $this->assertEquals($skedulrTask->id, $baseTask->taskable->id);
    }

    public function test_multiple_extended_tasks_stay_independent(): void
    {
        $skedulrTask1 = SkedulrTask::factory()->create(['title' => 'Task 1']);
        $skedulrTask2 = SkedulrTask::factory()->create(['title' => 'Task 2']);

        $baseTask1 = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask1->id,
            'taskable_type' => SkedulrTask::class,
        ]);
        $baseTask2 = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask2->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $this->assertEquals($skedulrTask1->id, $baseTask1->taskable->id);
        $this->assertEquals($skedulrTask2->id, $baseTask2->taskable->id);
        $this->assertNotEquals($skedulrTask1->id, $baseTask2->taskable->id);
    }

    public function test_soft_deleting_the_extension_leaves_the_base_task_with_a_null_relation(): void
    {
        $skedulrTask = SkedulrTask::factory()->create();
        $baseTask = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $skedulrTaskId = $skedulrTask->id;
        $skedulrTask->delete(); // soft delete

        $this->assertDatabaseHas('skedulr_tasks', ['id' => $skedulrTaskId]);
        $this->assertNotNull(SkedulrTask::withTrashed()->find($skedulrTaskId)->deleted_at);

        $this->assertDatabaseHas('tasks', ['id' => $baseTask->id]);
        $this->assertNull($baseTask->fresh()->taskable);
    }

    public function test_querying_base_tasks_by_polymorphic_type(): void
    {
        $skedulrTask = SkedulrTask::factory()->create();
        $baseTaskWithSkedulr = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $orphanedTask = BaseTask::factory()->create([
            'taskable_id' => null,
            'taskable_type' => null,
        ]);

        $this->assertEquals(
            [$baseTaskWithSkedulr->id],
            BaseTask::where('taskable_type', SkedulrTask::class)->pluck('id')->all()
        );

        $baseTaskIds = BaseTask::base()->pluck('id');
        $this->assertTrue($baseTaskIds->contains($orphanedTask->id));
        $this->assertFalse($baseTaskIds->contains($baseTaskWithSkedulr->id));
    }

    public function test_a_dangling_polymorphic_id_resolves_to_null(): void
    {
        $skedulrTask = SkedulrTask::factory()->create();
        $baseTask = BaseTask::factory()->create([
            'taskable_id' => $skedulrTask->id,
            'taskable_type' => SkedulrTask::class,
        ]);

        $this->assertInstanceOf(SkedulrTask::class, $baseTask->taskable);

        $baseTask->update(['taskable_id' => $skedulrTask->id + 1000]);
        $this->assertNull($baseTask->fresh()->taskable);
    }
}
