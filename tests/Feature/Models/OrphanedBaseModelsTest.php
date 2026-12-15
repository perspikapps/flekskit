<?php

namespace Tests\Feature\Models;

use App\Models\Task as BaseTask;
use App\Models\User as BaseUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Base models without a polymorphic extension.
 *
 * Core-only part of the former cross-module PolymorphicRelationshipsIntegrationTest:
 * the extension-specific cases now live in each module's own tests.
 *
 * @description Base users and tasks work independently when no module extends them
 */
class OrphanedBaseModelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_orphaned_base_models_without_polymorphic_relationships(): void
    {
        $orphanedUser = BaseUser::factory()->create([
            'userable_id' => null,
            'userable_type' => null,
        ]);

        $orphanedTask = BaseTask::factory()->create([
            'taskable_id' => null,
            'taskable_type' => null,
        ]);

        $this->assertNull($orphanedUser->userable);
        $this->assertNull($orphanedTask->taskable);

        $this->assertDatabaseHas('users', ['id' => $orphanedUser->id]);
        $this->assertDatabaseHas('tasks', ['id' => $orphanedTask->id]);
    }
}
