<?php

use App\Models\Team;
use App\Models\User;
use Modules\Skedulr\Filament\Pages\Calendar;
use Modules\Skedulr\Filament\Pages\Timeline;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;

if (! browserReady()) {
    return;
}

// Write "= visit(", not "capture(visit(": the browser plugin only recognises a
// module's browser test when a space comes before "visit(".
beforeEach(function () {
    $this->member = User::factory()->create(['name' => 'Alice Martin'])->refresh();
    $this->colleague = User::factory()->create(['name' => 'Bruno Petit']);
    $this->team = Team::factory()->create(['name' => 'Product team', 'user_id' => $this->member->id]);
    $this->team->users()->attach($this->colleague, ['role' => 'editor']);

    $task = fn (string $title, array $attributes) => Task::factory()->create([
        'title' => $title,
        'team_id' => $this->team->id,
        'owner_id' => $this->member->id,
        'assigned_to' => $this->colleague->id,
        'task_type' => Task::TASK_TYPE_NORMAL,
        'category' => 'Release',
        'tags' => ['web', 'launch'],
        'estimated_duration_minutes' => 120,
        'min_start_date' => null,
        'max_start_date' => null,
        'min_end_date' => null,
        'max_end_date' => null,
        ...$attributes,
    ]);

    $task('Write the release notes', ['status' => Task::STATUS_COMPLETED, 'priority' => Task::PRIORITY_NORMAL, 'progress_percentage' => 100, 'start_date' => now()->subDays(6), 'end_date' => now()->subDays(4)]);
    $this->overdue = $task('Fix the checkout page', ['status' => Task::STATUS_IN_PROGRESS, 'priority' => Task::PRIORITY_URGENT, 'progress_percentage' => 60, 'start_date' => now()->subDays(3), 'end_date' => now()->subDay()]);
    $this->task = $task('Publish the new site', ['status' => Task::STATUS_PENDING, 'priority' => Task::PRIORITY_HIGH, 'progress_percentage' => 0, 'start_date' => now()->addDays(2), 'end_date' => now()->addDays(3), 'depends_on_task_id' => $this->overdue->id, 'notes' => 'Switch the domain, then check the home page.']);
    $task('Launch day', ['status' => Task::STATUS_DRAFT, 'priority' => Task::PRIORITY_LOW, 'progress_percentage' => 0, 'task_type' => Task::TASK_TYPE_MILESTONE, 'assigned_to' => null, 'start_date' => null, 'end_date' => now()->addWeek(), 'depends_on_task_id' => $this->task->id]);

    $this->actingAs($this->member);
    $this->taskUrl = fn (string $page, array $parameters = []): string => TaskResource::getUrl($page, $parameters, isAbsolute: false, panel: 'app', tenant: $this->team);
});

it('shows the task list', function () {
    $page = visit(($this->taskUrl)('index'))->assertSee('Publish the new site');

    capture($page, 'skedulr-tasks');
});

it('shows the task list in dark mode', function () {
    $page = visit(($this->taskUrl)('index'))->inDarkMode()->assertSee('Publish the new site');

    capture($page, 'skedulr-tasks-dark');
});

it('shows the create form', function () {
    $page = visit(($this->taskUrl)('create'))->assertSee('Task Information');

    capture($page, 'skedulr-task-create');
});

it('shows a task with the task it depends on', function () {
    $page = visit(($this->taskUrl)('view', ['record' => $this->task]))->assertSee('Fix the checkout page');

    capture($page, 'skedulr-task-view');
});

it('shows the edit form', function () {
    $page = visit(($this->taskUrl)('edit', ['record' => $this->task]))->assertSee('Task Information');

    capture($page, 'skedulr-task-edit');
});

it('creates a task from the form', function () {
    visit(($this->taskUrl)('create'))
        ->fill('[id="form.title"]', 'Call the printer')
        ->click('#form button[type="submit"]')
        ->assertSee('View Call the printer');

    expect(Task::firstWhere('title', 'Call the printer'))
        ->team_id->toBe($this->team->id)
        ->owner_id->toBe($this->member->id);
});

it('completes a task from its page', function () {
    $page = visit(($this->taskUrl)('view', ['record' => $this->overdue]))
        ->click('Mark Completed')
        ->click('Confirm')
        ->assertDontSee('Mark Completed');

    capture($page, 'skedulr-task-completed');

    expect($this->overdue->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});

it('says why a task cannot be completed yet', function () {
    $page = visit(($this->taskUrl)('view', ['record' => $this->task]))
        ->click('Mark Completed')
        ->click('Confirm')
        ->assertSee('depends on it.');

    capture($page, 'skedulr-task-waiting');

    expect($this->task->fresh()->status)->toBe(Task::STATUS_PENDING);
});

it('shows a wrong plan in the form', function () {
    $page = visit(($this->taskUrl)('edit', ['record' => $this->overdue]))
        ->fill('[id="form.end_date"]', now()->subWeek()->format('Y-m-d\TH:i:s'))
        ->click('Save changes')
        ->assertSee('The end date cannot be before the start date.');

    capture($page, 'skedulr-task-wrong-dates');
});

it('shows how a task repeats', function (bool $dark) {
    $this->overdue->update(['recurrence_rules' => ['freq' => Task::REPEAT_MONTHLY], 'recurrence_end' => now()->addYear()]);

    $page = visit(($this->taskUrl)('edit', ['record' => $this->overdue]));
    $page = ($dark ? $page->inDarkMode() : $page)->assertSee('Repeats Until')->assertValue('[id="form.recurrence_rules.freq"]', Task::REPEAT_MONTHLY);

    capture($page, 'skedulr-task-repeats'.($dark ? '-dark' : ''));
})->with(['light' => false, 'dark' => true]);

it('shows the month of the team', function (string $class, string $name, bool $dark) {
    // Mid-month, so that every task falls in the month on screen
    $this->travelTo(now()->startOfMonth()->addDays(14)->setTime(10, 0));
    foreach (Task::all() as $i => $task) {
        $task->update(['start_date' => now()->addDays($i * 3 - 6), 'end_date' => now()->addDays($i * 4 - 4)]);
    }

    $url = $class::getUrl(['month' => now()->format('Y-m')], isAbsolute: false, panel: 'app', tenant: $this->team);
    $page = visit($url);
    $page = ($dark ? $page->inDarkMode() : $page)->assertSee('Publish the new site');

    capture($page, $name);

    $page->assertScript('[...document.querySelectorAll("main nav[aria-label=Month] a, main ul a")].filter(a => a.offsetParent).every(a => a.getBoundingClientRect().height >= 44)')
        ->click('Next month')
        ->assertSee(now()->startOfMonth()->addMonth()->format('F Y'));
})->with([
    'calendar' => [Calendar::class, 'skedulr-calendar', false],
    'calendar in dark mode' => [Calendar::class, 'skedulr-calendar-dark', true],
    'timeline' => [Timeline::class, 'skedulr-timeline', false],
    'timeline in dark mode' => [Timeline::class, 'skedulr-timeline-dark', true],
]);
