<?php

namespace Modules\Skedulr\Actions;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Skedulr\Models\Task;

/**
 * RepeatTask Action
 *
 * Creates the next task of a completed task that repeats, and hands the repetition over to it.
 * A completed task therefore creates one next task at most, even when it is completed again.
 */
class RepeatTask
{
    /**
     * @return Task|null The next task, or null when nothing repeats or the last date is reached
     */
    public function handle(Task $task): ?Task
    {
        $from = $task->start_date ?? $task->end_date;
        $rules = $task->recurrence_rules ?? [];

        if (! $from || ! $task->isCompleted()) {
            return null;
        }

        // February shortens the 31st to the 28th: remember the 31st for March
        $day = $from->isLastOfMonth() ? max($from->day, (int) ($rules['bymonthday'] ?? 0)) : $from->day;

        $next = match ($rules['freq'] ?? null) {
            Task::REPEAT_DAILY => $from->copy()->addDay(),
            Task::REPEAT_WEEKLY => $from->copy()->addWeek(),
            Task::REPEAT_MONTHLY => $this->nextMonth($from, $day),
            default => null,
        };

        if (! $next || $task->recurrence_end?->copy()->endOfDay()->isBefore($next)) {
            return null;
        }

        $days = (int) round($from->diffInDays($next));

        return DB::transaction(function () use ($task, $rules, $day, $days): Task {
            $copy = app(DuplicateTask::class)->handle($task);
            $copy->update([
                ...array_map(
                    fn (?CarbonInterface $date) => $date?->copy()->addDays($days),
                    $task->only(['start_date', 'end_date', 'min_start_date', 'max_start_date', 'min_end_date', 'max_end_date']),
                ),
                'depends_on_task_id' => null, // that task is done, and belongs to the previous round
                'recurrence_rules' => [...$rules, 'bymonthday' => $day],
            ]);
            $task->update(['recurrence_rules' => null, 'recurrence_end' => null]);

            return $copy;
        });
    }

    private function nextMonth(CarbonInterface $from, int $day): CarbonInterface
    {
        $next = $from->copy()->addMonthNoOverflow();

        return $next->setDay(min($day, $next->daysInMonth));
    }
}
