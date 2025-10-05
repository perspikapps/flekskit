<?php

namespace Modules\Skedulr\Actions;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\Skedulr\Models\Task;
use Modules\Skedulr\Models\TaskDependency;

/**
 * Action for calculating critical path
 *
 * @package Modules\Skedulr\Actions
 * @description Calculates the critical path through task dependencies using forward and backward pass
 */
class CalculateCriticalPath
{
    /**
     * Calculate critical path for a set of tasks.
     *
     * @param array $parameters Parameters containing optional task_ids array or project scope
     * @return array Critical path with earliest/latest times and slack
     * @throws \Exception If calculation fails
     */
    public function handle(array $parameters = []): array
    {
        $taskIds = $parameters['task_ids'] ?? null;
        
        // Get all relevant tasks with their dependencies
        $tasks = $taskIds
            ? Task::with(['predecessorDependencies.dependsOnTask', 'successorDependencies.task'])
                ->whereIn('id', $taskIds)
                ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED])
                ->get()
            : Task::with(['predecessorDependencies.dependsOnTask', 'successorDependencies.task'])
                ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED])
                ->get();

        if ($tasks->isEmpty()) {
            return [
                'critical_path' => [],
                'total_duration' => 0,
                'project_start' => null,
                'project_end' => null,
            ];
        }

        // Calculate earliest start/finish times (forward pass)
        $taskData = $this->forwardPass($tasks);

        // Calculate latest start/finish times (backward pass)
        $taskData = $this->backwardPass($tasks, $taskData);

        // Calculate slack and identify critical path
        $taskData = $this->calculateSlackAndCriticalPath($taskData);

        // Find the critical path tasks
        $criticalTasks = collect($taskData)
            ->filter(fn($data) => $data['is_critical'])
            ->sortBy('earliest_start')
            ->values()
            ->toArray();

        $projectStart = collect($taskData)->min('earliest_start');
        $projectEnd = collect($taskData)->max('earliest_finish');
        
        return [
            'critical_path' => $criticalTasks,
            'all_tasks' => $taskData,
            'total_duration' => $projectStart && $projectEnd 
                ? Carbon::parse($projectStart)->diffInMinutes(Carbon::parse($projectEnd))
                : 0,
            'project_start' => $projectStart,
            'project_end' => $projectEnd,
        ];
    }

    /**
     * Forward pass: Calculate earliest start and finish times.
     *
     * @param Collection<int, Task> $tasks Tasks to process
     * @return array Task data with earliest times
     */
    protected function forwardPass(Collection $tasks): array
    {
        $taskData = [];
        $processed = [];

        // Initialize all tasks
        foreach ($tasks as $task) {
            $taskData[$task->id] = [
                'task_id' => $task->id,
                'title' => $task->title,
                'duration' => $task->estimated_duration_minutes ?? 0,
                'earliest_start' => null,
                'earliest_finish' => null,
                'latest_start' => null,
                'latest_finish' => null,
                'slack' => null,
                'is_critical' => false,
            ];
        }

        // Process tasks in dependency order
        $maxIterations = count($tasks) * 2; // Prevent infinite loop
        $iteration = 0;
        
        while (count($processed) < count($tasks) && $iteration < $maxIterations) {
            $iteration++;
            
            foreach ($tasks as $task) {
                if (in_array($task->id, $processed)) {
                    continue;
                }

                // Check if all predecessors are processed
                $predecessors = $task->predecessorDependencies;
                $canProcess = true;
                $maxPredecessorFinish = null;

                foreach ($predecessors as $dependency) {
                    if (!in_array($dependency->depends_on_task_id, $processed)) {
                        $canProcess = false;
                        break;
                    }

                    $predFinish = $taskData[$dependency->depends_on_task_id]['earliest_finish'];
                    if ($predFinish) {
                        $predFinishDate = Carbon::parse($predFinish)->addMinutes($dependency->lag_minutes);
                        if (!$maxPredecessorFinish || $predFinishDate->gt($maxPredecessorFinish)) {
                            $maxPredecessorFinish = $predFinishDate;
                        }
                    }
                }

                if (!$canProcess) {
                    continue;
                }

                // Calculate earliest times
                $earliestStart = $maxPredecessorFinish ?? ($task->start_date ?? now());
                $earliestFinish = $earliestStart->copy()->addMinutes($taskData[$task->id]['duration']);

                $taskData[$task->id]['earliest_start'] = $earliestStart->toDateTimeString();
                $taskData[$task->id]['earliest_finish'] = $earliestFinish->toDateTimeString();

                $processed[] = $task->id;
            }
        }

        return $taskData;
    }

    /**
     * Backward pass: Calculate latest start and finish times.
     *
     * @param Collection<int, Task> $tasks Tasks to process
     * @param array $taskData Task data from forward pass
     * @return array Task data with latest times
     */
    protected function backwardPass(Collection $tasks, array $taskData): array
    {
        $processed = [];

        // Find project end date (maximum earliest finish)
        $projectEnd = Carbon::parse(collect($taskData)->max('earliest_finish'));

        // Initialize tasks with no successors
        foreach ($tasks as $task) {
            if ($task->successorDependencies->isEmpty()) {
                $taskData[$task->id]['latest_finish'] = $projectEnd->toDateTimeString();
                $taskData[$task->id]['latest_start'] = $projectEnd->copy()
                    ->subMinutes($taskData[$task->id]['duration'])
                    ->toDateTimeString();
            }
        }

        // Process tasks in reverse dependency order
        $maxIterations = count($tasks) * 2;
        $iteration = 0;

        while (count($processed) < count($tasks) && $iteration < $maxIterations) {
            $iteration++;

            foreach ($tasks->reverse() as $task) {
                if (in_array($task->id, $processed)) {
                    continue;
                }

                // Check if all successors are processed
                $successors = $task->successorDependencies;
                $canProcess = true;
                $minSuccessorStart = null;

                foreach ($successors as $dependency) {
                    if (!in_array($dependency->task_id, $processed)) {
                        $canProcess = false;
                        break;
                    }

                    $succStart = $taskData[$dependency->task_id]['latest_start'];
                    if ($succStart) {
                        $succStartDate = Carbon::parse($succStart)->subMinutes($dependency->lag_minutes);
                        if (!$minSuccessorStart || $succStartDate->lt($minSuccessorStart)) {
                            $minSuccessorStart = $succStartDate;
                        }
                    }
                }

                if (!$canProcess) {
                    continue;
                }

                // Calculate latest times
                if ($minSuccessorStart) {
                    $taskData[$task->id]['latest_finish'] = $minSuccessorStart->toDateTimeString();
                    $taskData[$task->id]['latest_start'] = $minSuccessorStart->copy()
                        ->subMinutes($taskData[$task->id]['duration'])
                        ->toDateTimeString();
                }

                $processed[] = $task->id;
            }
        }

        return $taskData;
    }

    /**
     * Calculate slack and identify critical path.
     *
     * @param array $taskData Task data with times
     * @return array Task data with slack and critical flag
     */
    protected function calculateSlackAndCriticalPath(array $taskData): array
    {
        foreach ($taskData as $taskId => &$data) {
            if ($data['earliest_start'] && $data['latest_start']) {
                $earliestStart = Carbon::parse($data['earliest_start']);
                $latestStart = Carbon::parse($data['latest_start']);
                $data['slack'] = $earliestStart->diffInMinutes($latestStart);
                $data['is_critical'] = $data['slack'] === 0 || $data['slack'] < 1;
            } else {
                $data['slack'] = null;
                $data['is_critical'] = false;
            }
        }

        return $taskData;
    }
}
