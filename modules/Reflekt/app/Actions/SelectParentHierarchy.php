<?php

namespace Modules\Reflekt\Actions;

use Modules\Reflekt\Models\Task;
use Illuminate\Support\Collection;

/**
 * Select Parent Hierarchy
 *
 * @package Modules\Reflekt\Actions
 * @description Selects the entire parent hierarchy chain for a given task
 */
class SelectParentHierarchy
{
    /**
     * Select the parent hierarchy chain for a task.
     *
     * @param array $parameters Parameters including 'task_id'
     * @return Collection Collection of tasks in the parent chain (from root to selected)
     * @throws \Exception If task not found or operation fails
     */
    public function handle(array $parameters): Collection
    {
        if (empty($parameters['task_id'])) {
            throw new \Exception('SelectParentHierarchy.handle: task_id is required');
        }

        // Find the task
        $task = Task::find($parameters['task_id']);
        if (!$task) {
            throw new \Exception('SelectParentHierarchy.handle: task not found');
        }

        // Get the full hierarchy chain (ancestors + current task)
        $hierarchyChain = $task->getHierarchyChain();

        return $hierarchyChain;
    }

    /**
     * Get unique tasks from multiple hierarchy selections.
     *
     * @param array $taskIds Array of task IDs that have been selected
     * @return Collection Collection of unique tasks across all selected hierarchies
     * @throws \Exception If operation fails
     */
    public function getUniqueTasksFromMultipleSelections(array $taskIds): Collection
    {
        $allTasks = collect();

        foreach ($taskIds as $taskId) {
            $hierarchyChain = $this->handle(['task_id' => $taskId]);
            $allTasks = $allTasks->merge($hierarchyChain);
        }

        // Return unique tasks by ID
        return $allTasks->unique('id');
    }
}
