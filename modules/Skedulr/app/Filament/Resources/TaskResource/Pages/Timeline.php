<?php

namespace Modules\Skedulr\Filament\Resources\TaskResource\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;

/**
 * Timeline Page
 *
 * @description Page for displaying Skedulr tasks in a chronological timeline format
 */
class Timeline extends Page
{
    use InteractsWithFormActions;

    protected static string $resource = TaskResource::class;

    protected static string $view = 'skedulr::filament.resources.task-resource.pages.timeline';

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Timeline';

    protected static ?string $title = 'Task Timeline';

    protected static ?int $navigationSort = 2;

    /**
     * Form data for filters
     */
    public ?array $data = [];

    /**
     * Grouped tasks for timeline display
     */
    public Collection $groupedTasks;

    /**
     * Mount the page with initial data
     */
    public function mount(): void
    {
        $this->form->fill([
            'status' => null,
            'priority' => null,
            'assigned_to' => null,
            'date_from' => null,
            'date_to' => null,
        ]);

        $this->loadTasks();
    }

    /**
     * Define the filter form
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('status')
                    ->label('Status')
                    ->options(Task::getStatuses())
                    ->multiple()
                    ->placeholder('All statuses'),

                Select::make('priority')
                    ->label('Priority')
                    ->options(Task::getPriorities())
                    ->multiple()
                    ->placeholder('All priorities'),

                Select::make('assigned_to')
                    ->label('Assigned To')
                    ->relationship('assignedUser', 'name')
                    ->searchable()
                    ->placeholder('All users'),

                DatePicker::make('date_from')
                    ->label('Date From')
                    ->placeholder('Select start date'),

                DatePicker::make('date_to')
                    ->label('Date To')
                    ->placeholder('Select end date'),
            ])
            ->columns(5)
            ->statePath('data');
    }

    /**
     * Apply filters and reload tasks
     */
    public function applyFilters(): void
    {
        $this->loadTasks();
    }

    /**
     * Clear all filters
     */
    public function clearFilters(): void
    {
        $this->form->fill([
            'status' => null,
            'priority' => null,
            'assigned_to' => null,
            'date_from' => null,
            'date_to' => null,
        ]);

        $this->loadTasks();
    }

    /**
     * Load and group tasks based on current filters
     */
    protected function loadTasks(): void
    {
        $query = Task::query()
            ->with(['owner', 'assignedUser', 'dependsOnTask']);

        // Apply filters
        $filters = $this->form->getState();

        if (!empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }

        if (!empty($filters['priority'])) {
            $query->whereIn('priority', $filters['priority']);
        }

        if (!empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('start_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('start_date', '<=', $filters['date_to']);
        }

        $tasks = $query->orderBy('start_date')->get();

        // Group tasks by date
        $this->groupedTasks = $this->groupTasksByDate($tasks);
    }

    /**
     * Group tasks by their start date
     */
    protected function groupTasksByDate(Collection $tasks): Collection
    {
        $grouped = collect();

        // Tasks with start dates - group by date
        $tasksWithDates = $tasks->filter(fn($task) => $task->start_date !== null);
        $dateGroups = $tasksWithDates->groupBy(fn($task) => $task->start_date->format('Y-m-d'));

        foreach ($dateGroups as $date => $dateTasks) {
            $grouped->put($date, [
                'date' => $tasksWithDates->first(fn($task) => $task->start_date->format('Y-m-d') === $date)->start_date,
                'tasks' => $dateTasks->sortBy('start_date')
            ]);
        }

        // Tasks without start dates - add as separate group
        $tasksWithoutDates = $tasks->filter(fn($task) => $task->start_date === null);
        if ($tasksWithoutDates->isNotEmpty()) {
            $grouped->put('no-date', [
                'date' => null,
                'tasks' => $tasksWithoutDates->sortBy('created_at')
            ]);
        }

        return $grouped->sortKeys();
    }

    /**
     * Get the priority color for a task
     */
    public function getPriorityColor(Task $task): string
    {
        return match ($task->priority) {
            Task::PRIORITY_URGENT => 'danger',
            Task::PRIORITY_HIGH => 'warning',
            Task::PRIORITY_NORMAL => 'info',
            Task::PRIORITY_LOW => 'gray',
            default => 'gray',
        };
    }

    /**
     * Get the status color for a task
     */
    public function getStatusColor(Task $task): string
    {
        return match ($task->status) {
            Task::STATUS_COMPLETED => 'success',
            Task::STATUS_IN_PROGRESS => 'info',
            Task::STATUS_PENDING => 'warning',
            Task::STATUS_CANCELLED, Task::STATUS_REFUSED => 'danger',
            Task::STATUS_ON_HOLD => 'gray',
            default => 'gray',
        };
    }
}