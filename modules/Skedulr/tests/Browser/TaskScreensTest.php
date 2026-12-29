<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

// Declaring a browser test boots Playwright, so declare none when the Vite
// assets are not built. Run "npm run build" first to enable them.
if (! is_file(dirname(__DIR__, 4).'/public/build/manifest.json')) {
    return;
}

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withVite();
    // phpunit.xml's "array" driver loses the session between two requests
    config(['session.driver' => 'file']);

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
    $overdue = $task('Fix the checkout page', ['status' => Task::STATUS_IN_PROGRESS, 'priority' => Task::PRIORITY_URGENT, 'progress_percentage' => 60, 'start_date' => now()->subDays(3), 'end_date' => now()->subDay()]);
    $this->task = $task('Publish the new site', ['status' => Task::STATUS_PENDING, 'priority' => Task::PRIORITY_HIGH, 'progress_percentage' => 0, 'start_date' => now()->addDays(2), 'end_date' => now()->addDays(3), 'depends_on_task_id' => $overdue->id, 'notes' => 'Switch the domain, then check the home page.']);
    $task('Launch day', ['status' => Task::STATUS_DRAFT, 'priority' => Task::PRIORITY_LOW, 'progress_percentage' => 0, 'task_type' => Task::TASK_TYPE_MILESTONE, 'assigned_to' => null, 'start_date' => null, 'end_date' => now()->addWeek(), 'depends_on_task_id' => $this->task->id]);

    $this->actingAs($this->member);
    $this->taskUrl = fn (string $page, array $parameters = []): string => TaskResource::getUrl($page, $parameters, isAbsolute: false, panel: 'app', tenant: $this->team);
});

it('shows every task screen', function (string $page, string $text, string $device) {
    $url = ($this->taskUrl)($page, in_array($page, ['view', 'edit']) ? ['record' => $this->task] : []);
    $visit = visit($url);
    $browser = $device === 'mobile' ? $visit->on()->mobile() : $visit;

    $browser->assertSee($text)
        ->assertSee($page === 'index' ? 'High and urgent priority tasks' : $text) // the statistics load last
        ->assertNoSmoke()
        ->screenshot(filename: "skedulr-task-{$page}-{$device}")
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
})->with([
    'list' => ['index', 'Publish the new site'],
    'create' => ['create', 'Task Information'],
    'view' => ['view', 'Fix the checkout page'],
    'edit' => ['edit', 'Task Information'],
])->with(['desktop', 'mobile']);

it('shows the task list in dark mode', function () {
    visit(($this->taskUrl)('index'))
        ->inDarkMode()
        ->assertSee('Publish the new site')
        ->assertSee('High and urgent priority tasks')
        ->assertNoSmoke()
        ->screenshot(filename: 'skedulr-task-index-dark');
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
    visit(($this->taskUrl)('view', ['record' => $this->task]))
        ->click('Mark Completed')
        ->click('Confirm')
        ->assertDontSee('Mark Completed')
        ->screenshot(filename: 'skedulr-task-completed');

    expect($this->task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});
