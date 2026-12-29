<?php

namespace Modules\Skedulr\Filament\Pages;

use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Modules\Skedulr\Actions\ListPlannedTasks;
use Modules\Skedulr\Filament\Clusters\Skedulr;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;

/**
 * Shows the team's tasks of one month, chosen with ?month=2027-01.
 */
abstract class MonthPage extends Page
{
    protected static ?string $cluster = Skedulr::class;

    #[Url]
    public string $month = '';

    public function getSubheading(): string|Htmlable|null
    {
        return $this->firstDay()->translatedFormat('F Y');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $first = $this->firstDay();

        return [
            'first' => $first,
            'last' => $first->endOfMonth(),
            'tasks' => $this->tasks($first),
            'undated' => TaskResource::getEloquentQuery()->whereNull(['start_date', 'end_date'])->count(),
        ];
    }

    /**
     * The background of a task's dot or bar.
     */
    public function taskColor(Task $task): string
    {
        return match ($task->isOverdue() ? 'danger' : TaskResource::statusColor($task->status)) {
            'danger' => 'bg-danger-500',
            'warning' => 'bg-warning-500',
            'success' => 'bg-success-500',
            'primary' => 'bg-primary-500',
            'info' => 'bg-info-500',
            default => 'bg-gray-400',
        };
    }

    public function taskStatus(Task $task): string
    {
        return $task->isOverdue() ? 'Overdue' : Task::getStatuses()[$task->status];
    }

    private function firstDay(): CarbonImmutable
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)
            ? CarbonImmutable::parse($this->month.'-01')
            : CarbonImmutable::now()->startOfMonth();
    }

    /**
     * @return Collection<int, Task>
     */
    private function tasks(CarbonImmutable $first): Collection
    {
        return app(ListPlannedTasks::class)->handle(
            TaskResource::getEloquentQuery()->with(['assignedUser', 'dependsOnTask']),
            $first,
            $first->endOfMonth(),
        );
    }
}
