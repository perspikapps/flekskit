<?php

namespace Modules\Skedulr\Actions;

use Carbon\Carbon;
use Modules\Skedulr\Models\Task;

/**
 * Action for calculating task slack time
 *
 * @package Modules\Skedulr\Actions
 * @description Calculates the slack (float) time available for a task without delaying the project
 */
class CalculateTaskSlack
{
    /**
     * Calculate slack time for a task.
     *
     * @param array $parameters Parameters containing task or task_id
     * @return array Slack time and related scheduling information
     * @throws \Exception If required parameters are missing
     */
    public function handle(array $parameters = []): array
    {
        $task = $parameters['task'] ?? null;
        
        if (!$task && !isset($parameters['task_id'])) {
            throw new \Exception('CalculateTaskSlack.handle: task or task_id is required');
        }

        if (!$task) {
            $task = Task::with(['predecessorDependencies.dependsOnTask', 'successorDependencies.task'])
                ->findOrFail($parameters['task_id']);
        }

        if (!$task->start_date || !$task->end_date) {
            return [
                'task_id' => $task->id,
                'has_schedule' => false,
                'slack_minutes' => null,
                'slack_hours' => null,
                'slack_days' => null,
                'message' => 'Task does not have scheduled start and end dates',
            ];
        }

        // Calculate earliest possible finish based on dependencies
        $earliestFinish = $this->calculateEarliestFinish($task);
        
        // Calculate latest allowable finish based on successors
        $latestFinish = $this->calculateLatestFinish($task);

        // Slack is the difference between latest and earliest finish
        $slackMinutes = $latestFinish
            ? $earliestFinish->diffInMinutes($latestFinish)
            : null;

        return [
            'task_id' => $task->id,
            'has_schedule' => true,
            'earliest_finish' => $earliestFinish->toDateTimeString(),
            'latest_finish' => $latestFinish?->toDateTimeString(),
            'slack_minutes' => $slackMinutes,
            'slack_hours' => $slackMinutes ? round($slackMinutes / 60, 2) : null,
            'slack_days' => $slackMinutes ? round($slackMinutes / (60 * 24), 2) : null,
            'is_critical' => $slackMinutes !== null && $slackMinutes <= 0,
            'can_be_delayed' => $slackMinutes !== null && $slackMinutes > 0,
        ];
    }

    /**
     * Calculate earliest possible finish time for a task.
     *
     * @param Task $task Task to calculate for
     * @return Carbon Earliest finish time
     */
    protected function calculateEarliestFinish(Task $task): Carbon
    {
        $earliestStart = $task->start_date;

        // Check predecessors
        foreach ($task->predecessorDependencies as $dependency) {
            $predecessor = $dependency->dependsOnTask;
            if ($predecessor && $predecessor->end_date) {
                $predFinish = $predecessor->end_date->copy()->addMinutes($dependency->lag_minutes);
                if ($predFinish->gt($earliestStart)) {
                    $earliestStart = $predFinish;
                }
            }
        }

        return $earliestStart->copy()->addMinutes($task->estimated_duration_minutes ?? 0);
    }

    /**
     * Calculate latest allowable finish time without delaying successors.
     *
     * @param Task $task Task to calculate for
     * @return Carbon|null Latest finish time or null if no constraints
     */
    protected function calculateLatestFinish(Task $task): ?Carbon
    {
        $latestFinish = null;

        // Check successors
        foreach ($task->successorDependencies as $dependency) {
            $successor = $dependency->task;
            if ($successor && $successor->start_date) {
                $succStart = $successor->start_date->copy()->subMinutes($dependency->lag_minutes);
                if (!$latestFinish || $succStart->lt($latestFinish)) {
                    $latestFinish = $succStart;
                }
            }
        }

        // If no successors, use task's current end date or project end
        return $latestFinish ?? $task->end_date;
    }
}
