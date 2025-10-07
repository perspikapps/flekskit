<?php

namespace Modules\Reflekt\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reflekt\Models\Task;
use Modules\Reflekt\Models\Session;
use Modules\Reflekt\Models\HierarchyLink;
use Modules\Reflekt\Actions\CreateCandidateTask;
use Modules\Reflekt\Actions\SelectParentHierarchy;
use Modules\Reflekt\Actions\CommitHierarchy;
use Modules\Reflekt\Actions\ValidateTaskStructure;

/**
 * Tests for Task Lifecycle
 *
 * @package Modules\Reflekt\Tests\Feature
 * @description Feature tests for complete task lifecycle in Reflekt
 */
class TaskLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test session
        $this->session = Session::create([
            'session_identifier' => 'test_session_' . time(),
            'root_objective' => 'Test objective',
            'status' => 'active',
            'expires_at' => now()->addHours(24),
        ]);
    }

    /**
     * Test creating a candidate task.
     *
     * @return void
     */
    public function test_can_create_candidate_task(): void
    {
        $action = new CreateCandidateTask();
        
        $task = $action->handle([
            'session_id' => $this->session->id,
            'title' => 'Implement user authentication to secure application',
            'verb' => 'Implement',
            'outcome' => 'user authentication',
            'objective' => 'secure application',
            'context' => "Create authentication system.\nInclude login and registration.\nEnsure password security.\nProvide session management.",
        ]);

        $this->assertInstanceOf(Task::class, $task);
        $this->assertEquals('candidate', $task->status);
        $this->assertEquals($this->session->id, $task->session_id);
        $this->assertEquals('Implement', $task->verb);
    }

    /**
     * Test task structure validation.
     *
     * @return void
     */
    public function test_validates_task_structure(): void
    {
        $validator = new ValidateTaskStructure();

        // Valid task
        $result = $validator->handle([
            'title' => 'Implement feature to improve performance',
            'verb' => 'Implement',
            'outcome' => 'feature',
            'objective' => 'improve performance',
            'context' => "Line 1\nLine 2\nLine 3",
        ]);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);

        // Invalid task (too few context lines)
        $result = $validator->handle([
            'title' => 'Implement feature to improve performance',
            'verb' => 'Implement',
            'outcome' => 'feature',
            'objective' => 'improve performance',
            'context' => "Only one line",
        ]);

        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }

    /**
     * Test selecting parent hierarchy.
     *
     * @return void
     */
    public function test_can_select_parent_hierarchy(): void
    {
        // Create a hierarchy: root -> child1 -> child2
        $root = Task::create([
            'title' => 'Root task to achieve goal',
            'verb' => 'Implement',
            'outcome' => 'root task',
            'objective' => 'achieve goal',
            'context' => "Root context\nLine 2\nLine 3",
            'status' => 'candidate',
            'session_id' => $this->session->id,
        ]);

        $child1 = Task::create([
            'title' => 'Child 1 task to support root',
            'verb' => 'Create',
            'outcome' => 'child 1 task',
            'objective' => 'support root',
            'context' => "Child 1 context\nLine 2\nLine 3",
            'status' => 'candidate',
            'session_id' => $this->session->id,
            'parent_task_id' => $root->id,
        ]);

        $child2 = Task::create([
            'title' => 'Child 2 task to support child 1',
            'verb' => 'Design',
            'outcome' => 'child 2 task',
            'objective' => 'support child 1',
            'context' => "Child 2 context\nLine 2\nLine 3",
            'status' => 'candidate',
            'session_id' => $this->session->id,
            'parent_task_id' => $child1->id,
        ]);

        $action = new SelectParentHierarchy();
        $hierarchy = $action->handle(['task_id' => $child2->id]);

        $this->assertCount(3, $hierarchy);
        $this->assertEquals($root->id, $hierarchy->first()->id);
        $this->assertEquals($child2->id, $hierarchy->last()->id);
    }

    /**
     * Test committing hierarchy.
     *
     * @return void
     */
    public function test_can_commit_hierarchy(): void
    {
        // Create a simple hierarchy
        $parent = Task::create([
            'title' => 'Parent task to achieve goal',
            'verb' => 'Implement',
            'outcome' => 'parent task',
            'objective' => 'achieve goal',
            'context' => "Parent context\nLine 2\nLine 3",
            'status' => 'candidate',
            'session_id' => $this->session->id,
        ]);

        $child = Task::create([
            'title' => 'Child task to support parent',
            'verb' => 'Create',
            'outcome' => 'child task',
            'objective' => 'support parent',
            'context' => "Child context\nLine 2\nLine 3",
            'status' => 'candidate',
            'session_id' => $this->session->id,
            'parent_task_id' => $parent->id,
        ]);

        $action = new CommitHierarchy();
        $result = $action->handle([
            'task_ids' => [$child->id],
            'session_id' => $this->session->id,
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['committed_tasks_count']);
        $this->assertEquals(1, $result['links_created_count']);

        // Verify tasks are now selected
        $parent->refresh();
        $child->refresh();
        $this->assertEquals('selected', $parent->status);
        $this->assertEquals('selected', $child->status);

        // Verify link was created
        $link = HierarchyLink::where('parent_task_id', $parent->id)
            ->where('child_task_id', $child->id)
            ->first();
        $this->assertNotNull($link);

        // Verify link convergence was incremented
        $this->assertEquals(1, $child->link_convergence_count);
        $this->assertNotNull($child->last_linked_at);
    }

    /**
     * Test link convergence increment.
     *
     * @return void
     */
    public function test_increments_link_convergence(): void
    {
        $task = Task::create([
            'title' => 'Task to test convergence',
            'verb' => 'Test',
            'outcome' => 'convergence',
            'objective' => 'verify system',
            'context' => "Test context\nLine 2\nLine 3",
            'status' => 'selected',
            'link_convergence_count' => 10,
        ]);

        // Test relevance calculation
        $relevance1 = $task->calculateRelevanceWeight(0.8);
        $this->assertGreaterThan(0.8, $relevance1);

        // Increment convergence
        $task->increment('link_convergence_count');
        $task->refresh();

        $relevance2 = $task->calculateRelevanceWeight(0.8);
        $this->assertGreaterThan($relevance1, $relevance2);
    }

    /**
     * Test convergence confidence labels.
     *
     * @return void
     */
    public function test_convergence_confidence_labels(): void
    {
        $lowTask = Task::create([
            'title' => 'Low convergence task to test',
            'verb' => 'Test',
            'outcome' => 'low convergence',
            'objective' => 'verify labels',
            'context' => "Low context\nLine 2\nLine 3",
            'status' => 'selected',
            'link_convergence_count' => 5,
        ]);

        $mediumTask = Task::create([
            'title' => 'Medium convergence task to test',
            'verb' => 'Test',
            'outcome' => 'medium convergence',
            'objective' => 'verify labels',
            'context' => "Medium context\nLine 2\nLine 3",
            'status' => 'selected',
            'link_convergence_count' => 15,
        ]);

        $highTask = Task::create([
            'title' => 'High convergence task to test',
            'verb' => 'Test',
            'outcome' => 'high convergence',
            'objective' => 'verify labels',
            'context' => "High context\nLine 2\nLine 3",
            'status' => 'selected',
            'link_convergence_count' => 35,
        ]);

        $this->assertEquals('Lower confidence', $lowTask->getConvergenceConfidence());
        $this->assertEquals('Medium confidence', $mediumTask->getConvergenceConfidence());
        $this->assertEquals('High confidence', $highTask->getConvergenceConfidence());
    }
}
