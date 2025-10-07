<?php

namespace Modules\Reflekt\Actions;

use Modules\Reflekt\Models\Task;
use Modules\Reflekt\Models\Session;
use Modules\Reflekt\Models\HierarchyLink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Commit Hierarchy
 *
 * @package Modules\Reflekt\Actions
 * @description Commits selected candidate tasks to permanent status and creates hierarchy links
 */
class CommitHierarchy
{
    /**
     * Commit selected tasks to permanent status.
     *
     * @param array $parameters Parameters including 'task_ids' array and 'session_id'
     * @return array Result with counts and committed tasks
     * @throws \Exception If commit fails
     */
    public function handle(array $parameters): array
    {
        if (empty($parameters['task_ids']) || !is_array($parameters['task_ids'])) {
            throw new \Exception('CommitHierarchy.handle: task_ids array is required');
        }

        if (empty($parameters['session_id'])) {
            throw new \Exception('CommitHierarchy.handle: session_id is required');
        }

        // Verify session exists
        $session = Session::find($parameters['session_id']);
        if (!$session) {
            throw new \Exception('CommitHierarchy.handle: session not found');
        }

        // Get all selected tasks
        $selectAction = new SelectParentHierarchy();
        $selectedTasks = $selectAction->getUniqueTasksFromMultipleSelections($parameters['task_ids']);

        if ($selectedTasks->isEmpty()) {
            throw new \Exception('CommitHierarchy.handle: no tasks to commit');
        }

        // Use database transaction for consistency
        DB::beginTransaction();

        try {
            $committedCount = 0;
            $linksCreatedCount = 0;

            foreach ($selectedTasks as $task) {
                // Update task status from candidate to selected
                if ($task->status === Task::STATUS_CANDIDATE) {
                    $task->status = Task::STATUS_SELECTED;
                    $task->save();
                    $committedCount++;
                }

                // Create hierarchy link if task has a parent
                if ($task->parent_task_id) {
                    // Check if link already exists in this session
                    $existingLink = HierarchyLink::where('parent_task_id', $task->parent_task_id)
                        ->where('child_task_id', $task->id)
                        ->where('session_id', $session->id)
                        ->first();

                    if (!$existingLink) {
                        // Create new hierarchy link
                        $link = HierarchyLink::create([
                            'parent_task_id' => $task->parent_task_id,
                            'child_task_id' => $task->id,
                            'session_id' => $session->id,
                            'link_type' => HierarchyLink::TYPE_REFINED_NEW,
                            'status' => HierarchyLink::STATUS_ACTIVE,
                        ]);

                        $linksCreatedCount++;

                        // Increment link convergence count on child task
                        $task->increment('link_convergence_count');
                        $task->last_linked_at = now();
                        $task->save();
                    }
                }
            }

            // Mark session as committed
            $session->status = 'committed';
            $session->committed_at = now();
            $session->save();

            DB::commit();

            return [
                'success' => true,
                'committed_tasks_count' => $committedCount,
                'links_created_count' => $linksCreatedCount,
                'total_tasks' => $selectedTasks->count(),
                'committed_tasks' => $selectedTasks,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('CommitHierarchy.handle: Transaction failed - ' . $e->getMessage());
        }
    }

    /**
     * Create a link to an existing task.
     *
     * @param array $parameters Parameters including 'parent_task_id', 'existing_task_id', 'session_id'
     * @return HierarchyLink The created link
     * @throws \Exception If link creation fails
     */
    public function linkToExistingTask(array $parameters): HierarchyLink
    {
        if (empty($parameters['parent_task_id']) || empty($parameters['existing_task_id']) || empty($parameters['session_id'])) {
            throw new \Exception('CommitHierarchy.linkToExistingTask: parent_task_id, existing_task_id, and session_id are required');
        }

        // Verify both tasks exist
        $parentTask = Task::find($parameters['parent_task_id']);
        $existingTask = Task::find($parameters['existing_task_id']);

        if (!$parentTask || !$existingTask) {
            throw new \Exception('CommitHierarchy.linkToExistingTask: one or both tasks not found');
        }

        // Verify existing task is selected
        if ($existingTask->status !== Task::STATUS_SELECTED) {
            throw new \Exception('CommitHierarchy.linkToExistingTask: can only link to selected tasks');
        }

        // Create link
        $link = HierarchyLink::create([
            'parent_task_id' => $parameters['parent_task_id'],
            'child_task_id' => $parameters['existing_task_id'],
            'session_id' => $parameters['session_id'],
            'link_type' => HierarchyLink::TYPE_LINKED_EXISTING,
            'status' => HierarchyLink::STATUS_ACTIVE,
        ]);

        // Increment link convergence on existing task
        $existingTask->increment('link_convergence_count');
        $existingTask->last_linked_at = now();
        $existingTask->save();

        return $link;
    }
}
