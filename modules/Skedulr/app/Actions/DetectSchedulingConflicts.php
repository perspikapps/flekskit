<?php

namespace Modules\Skedulr\Actions;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\Skedulr\Models\CalendarEvent;
use Modules\Skedulr\Models\Task;

/**
 * Action for detecting scheduling conflicts
 *
 * @package Modules\Skedulr\Actions
 * @description Performs real-time overlap analysis across tasks and external calendar events
 */
class DetectSchedulingConflicts
{
    /**
     * Detect conflicts for a given time period.
     *
     * @param array $parameters Parameters containing start_date, end_date, and optional exclude_task_id
     * @return array Array of conflicts with details
     * @throws \Exception If required parameters are missing
     */
    public function handle(array $parameters = []): array
    {
        if (!isset($parameters['start_date']) || !isset($parameters['end_date'])) {
            throw new \Exception('DetectSchedulingConflicts.handle: start_date and end_date are required');
        }

        $startDate = $parameters['start_date'] instanceof Carbon
            ? $parameters['start_date']
            : Carbon::parse($parameters['start_date']);

        $endDate = $parameters['end_date'] instanceof Carbon
            ? $parameters['end_date']
            : Carbon::parse($parameters['end_date']);

        $excludeTaskId = $parameters['exclude_task_id'] ?? null;
        $userId = $parameters['user_id'] ?? null;

        $conflicts = [];

        // Check for conflicting tasks
        $conflictingTasks = $this->findConflictingTasks($startDate, $endDate, $excludeTaskId, $userId);
        if ($conflictingTasks->isNotEmpty()) {
            $conflicts[] = [
                'type' => 'task',
                'count' => $conflictingTasks->count(),
                'items' => $conflictingTasks->map(fn (Task $task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'start_date' => $task->start_date?->toDateTimeString(),
                    'end_date' => $task->end_date?->toDateTimeString(),
                    'priority' => $task->priority,
                    'status' => $task->status,
                ])->toArray(),
            ];
        }

        // Check for conflicting calendar events
        $conflictingEvents = $this->findConflictingEvents($startDate, $endDate, $userId);
        if ($conflictingEvents->isNotEmpty()) {
            $conflicts[] = [
                'type' => 'calendar_event',
                'count' => $conflictingEvents->count(),
                'items' => $conflictingEvents->map(fn (CalendarEvent $event) => [
                    'id' => $event->id,
                    'summary' => $event->summary,
                    'start_date' => $event->start_date->toDateTimeString(),
                    'end_date' => $event->end_date->toDateTimeString(),
                    'location' => $event->location,
                    'calendar_name' => $event->externalCalendar->name ?? 'Unknown',
                ])->toArray(),
            ];
        }

        return [
            'has_conflicts' => count($conflicts) > 0,
            'total_conflicts' => array_sum(array_column($conflicts, 'count')),
            'conflicts' => $conflicts,
            'checked_period' => [
                'start' => $startDate->toDateTimeString(),
                'end' => $endDate->toDateTimeString(),
            ],
        ];
    }

    /**
     * Find tasks that overlap with the given time period.
     *
     * @param Carbon $startDate Start of period to check
     * @param Carbon $endDate End of period to check
     * @param int|null $excludeTaskId Task ID to exclude from check
     * @param int|null $userId Filter by user
     * @return Collection<int, Task>
     */
    protected function findConflictingTasks(
        Carbon $startDate,
        Carbon $endDate,
        ?int $excludeTaskId = null,
        ?int $userId = null
    ): Collection {
        $query = Task::query()
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereNotIn('status', [Task::STATUS_COMPLETED, Task::STATUS_CANCELLED])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where(function ($q2) use ($startDate, $endDate) {
                    // Task starts before and ends after our period starts
                    $q2->where('start_date', '<', $endDate)
                        ->where('end_date', '>', $startDate);
                });
            });

        if ($excludeTaskId) {
            $query->where('id', '!=', $excludeTaskId);
        }

        if ($userId) {
            $query->where(function ($q) use ($userId) {
                $q->where('owner_id', $userId)
                    ->orWhere('assigned_to', $userId);
            });
        }

        return $query->get();
    }

    /**
     * Find calendar events that overlap with the given time period.
     *
     * @param Carbon $startDate Start of period to check
     * @param Carbon $endDate End of period to check
     * @param int|null $userId Filter by calendar owner
     * @return Collection<int, CalendarEvent>
     */
    protected function findConflictingEvents(
        Carbon $startDate,
        Carbon $endDate,
        ?int $userId = null
    ): Collection {
        $query = CalendarEvent::query()
            ->where('status', '!=', CalendarEvent::STATUS_CANCELLED)
            ->where('start_date', '<', $endDate)
            ->where('end_date', '>', $startDate)
            ->with('externalCalendar');

        if ($userId) {
            $query->whereHas('externalCalendar', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->where('is_active', true);
            });
        }

        return $query->get();
    }
}
