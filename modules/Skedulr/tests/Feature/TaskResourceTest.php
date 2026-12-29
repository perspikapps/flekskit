<?php

use App\Models\Team;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Skedulr\Filament\Pages\Calendar;
use Modules\Skedulr\Filament\Pages\Timeline;
use Modules\Skedulr\Filament\Resources\TaskResource;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\CreateTask;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\EditTask;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\ListTasks;
use Modules\Skedulr\Filament\Resources\TaskResource\Pages\ViewTask;
use Modules\Skedulr\Filament\Widgets\TaskStatsWidget;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->member = User::factory()->create()->refresh();
    $this->team = Team::factory()->create(['user_id' => $this->member->id]);
    $this->colleague = User::factory()->create();
    $this->team->users()->attach($this->colleague, ['role' => 'editor']);

    $this->outsider = User::factory()->create();
    $this->otherTeam = Team::factory()->create(['user_id' => $this->outsider->id]);

    $this->task = Task::factory()->create([
        'title' => 'Our task',
        'team_id' => $this->team->id,
        'owner_id' => $this->member->id,
        'assigned_to' => null, // the factory may pick someone outside the team
        'status' => Task::STATUS_PENDING,
    ]);
    $this->foreignTask = Task::factory()->create([
        'title' => 'Their secret task',
        'team_id' => $this->otherTeam->id,
        'owner_id' => $this->outsider->id,
        'assigned_to' => null, // the factory may pick someone outside the team
        'status' => Task::STATUS_PENDING,
    ]);

    $this->actingAs($this->member);
    Filament::setCurrentPanel('app');
    Filament::setTenant($this->team);
    Filament::bootCurrentPanel();
});

it('registers the task screens on the app panel only', function () {
    expect(Filament::getPanel('app')->getResources())->toContain(TaskResource::class)
        ->and(Filament::getPanel('admin')->getResources())->not->toContain(TaskResource::class);
});

it('serves every task page', function (string $page) {
    $this->get(TaskResource::getUrl($page, $page === 'index' || $page === 'create' ? [] : ['record' => $this->task]))
        ->assertOk()
        ->assertDontSee('Their secret task');
})->with(['index', 'create', 'view', 'edit']);

it('answers 404 for a task of another team', function (string $page) {
    $this->get(TaskResource::getUrl($page, ['record' => $this->foreignTask]))->assertNotFound();
})->with(['view', 'edit']);

it('refuses a team the user does not belong to', function () {
    $this->get(TaskResource::getUrl('index', tenant: $this->otherTeam))->assertNotFound();
});

it('lists and counts only the tasks of the current team', function () {
    Livewire::test(ListTasks::class)
        ->assertCanSeeTableRecords([$this->task])
        ->assertCanNotSeeTableRecords([$this->foreignTask]);

    expect(TaskResource::getNavigationBadge())->toBe('1');

    $stats = (fn () => $this->getStats())->call(new TaskStatsWidget);

    expect($stats[0]->getValue())->toBe(1)
        ->and($stats[3]->getValue())->toBe(1);
});

it('renders every status, priority and type', function () {
    foreach (array_keys(Task::getStatuses()) as $i => $status) {
        Task::factory()->create([
            'team_id' => $this->team->id,
            'owner_id' => $this->member->id,
            'status' => $status,
            'priority' => array_keys(Task::getPriorities())[$i % 4],
            'task_type' => array_keys(Task::getTaskTypes())[$i % 4],
            'tags' => ['a', 'b'],
            'depends_on_task_id' => $this->task->id,
        ]);
    }

    Livewire::test(ListTasks::class)->assertOk()->assertSee('In Progress')->assertSee('On Hold');
    Livewire::test(ViewTask::class, ['record' => $this->task->getKey()])->assertOk();
    Livewire::test(ViewTask::class, ['record' => Task::latest('id')->first()->getKey()])
        ->assertOk()
        ->assertSee('Our task');
});

it('filters the list from a badge link', function () {
    $completed = Task::factory()->completed()->create(['team_id' => $this->team->id]);

    Livewire::withQueryParams(['filters' => ['status' => ['values' => [Task::STATUS_COMPLETED]]]])
        ->test(ListTasks::class)
        ->assertCanSeeTableRecords([$completed])
        ->assertCanNotSeeTableRecords([$this->task]);
});

it('creates a task in the current team', function () {
    Livewire::test(CreateTask::class)
        ->fillForm([
            'title' => 'New task',
            'owner_id' => $this->member->id,
            'assigned_to' => $this->colleague->id,
            'depends_on_task_id' => $this->task->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Task::firstWhere('title', 'New task'))
        ->team_id->toBe($this->team->id)
        ->assigned_to->toBe($this->colleague->id)
        ->ics_uid->not->toBeNull();
});

it('refuses people and dependencies of another team', function () {
    Livewire::test(CreateTask::class)
        ->fillForm([
            'title' => 'New task',
            'owner_id' => $this->outsider->id,
            'assigned_to' => $this->outsider->id,
            'depends_on_task_id' => $this->foreignTask->id,
        ])
        ->call('create')
        ->assertHasFormErrors(['owner_id', 'assigned_to', 'depends_on_task_id']);
});

it('edits a task', function () {
    Livewire::test(EditTask::class, ['record' => $this->task->getKey()])
        ->fillForm(['title' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->task->fresh()->title)->toBe('Renamed');
});

it('completes a task from each screen', function (string $page) {
    $test = $page === ListTasks::class
        ? Livewire::test($page)->callAction(TestAction::make('mark_completed')->table($this->task))
        : Livewire::test($page, ['record' => $this->task->getKey()])->callAction('mark_completed');
    $test->assertHasNoErrors();

    expect($this->task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
})->with([ListTasks::class, ViewTask::class, EditTask::class]);

it('shows a wrong plan on the field at fault', function () {
    $next = Task::factory()->create(['team_id' => $this->team->id, 'owner_id' => $this->member->id, 'assigned_to' => null, 'depends_on_task_id' => $this->task->id]);

    Livewire::test(CreateTask::class)
        ->fillForm([
            'title' => 'New task',
            'start_date' => '2027-01-10 09:00:00',
            'end_date' => '2027-01-09 09:00:00',
            'depends_on_task_id' => $this->task->id,
            'status' => Task::STATUS_IN_PROGRESS,
        ])
        ->call('create')
        ->assertHasFormErrors(['end_date', 'status']);

    Livewire::test(EditTask::class, ['record' => $this->task->getKey()])
        ->fillForm(['depends_on_task_id' => $next->id])
        ->call('save')
        ->assertHasFormErrors(['depends_on_task_id']);

    expect(Task::where('title', 'New task')->exists())->toBeFalse()
        ->and($this->task->fresh()->depends_on_task_id)->toBeNull();
});

it('completes a selection in the order of its dependencies', function () {
    $next = Task::factory()->create(['team_id' => $this->team->id, 'owner_id' => $this->member->id, 'assigned_to' => null, 'status' => Task::STATUS_PENDING, 'depends_on_task_id' => $this->task->id]);

    Livewire::test(ListTasks::class)
        ->callAction(TestAction::make('mark_completed')->table($next))
        ->assertNotified('Not completed');
    expect($next->fresh()->status)->toBe(Task::STATUS_PENDING);

    Livewire::test(ListTasks::class)
        ->selectTableRecords([$next->getKey(), $this->task->getKey()])
        ->callAction(TestAction::make('mark_completed')->table()->bulk())
        ->assertNotNotified('Not completed');
    expect($next->fresh()->status)->toBe(Task::STATUS_COMPLETED)
        ->and($this->task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});

it('sets how a task repeats, and creates the next one when the form completes it', function () {
    Livewire::test(CreateTask::class)
        ->fillForm(['title' => 'Backup', 'recurrence_rules' => ['freq' => Task::REPEAT_WEEKLY]])
        ->call('create')
        ->assertHasFormErrors(['recurrence_rules.freq'])
        ->fillForm(['start_date' => '2027-01-04 09:00:00', 'recurrence_end' => '2027-01-11'])
        ->call('create')
        ->assertHasNoFormErrors();
    $task = Task::firstWhere('title', 'Backup');

    Livewire::test(ViewTask::class, ['record' => $task->getKey()])->assertSee('Every week')->assertSee('Jan 11, 2027');
    Livewire::test(EditTask::class, ['record' => $task->getKey()])
        ->fillForm(['status' => Task::STATUS_COMPLETED])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Task::where('title', 'Backup')->count())->toBe(2)
        ->and(Task::where('title', 'Backup')->latest('id')->first()->start_date->toDateString())->toBe('2027-01-11');
});

it('does not repeat twice when the form is saved after the completion', function () {
    $this->task->update(['recurrence_rules' => ['freq' => Task::REPEAT_DAILY]]);

    Livewire::test(EditTask::class, ['record' => $this->task->getKey()])
        ->callAction('mark_completed')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Task::where('title', 'Our task')->count())->toBe(2);
});

it('duplicates a task', function () {
    $this->task->generateIcsUid();

    Livewire::test(ViewTask::class, ['record' => $this->task->getKey()])
        ->callAction('duplicate')
        ->assertHasNoErrors();

    expect(Task::where('title', 'Our task')->count())->toBe(2);
});

it('shows the tasks of the team in the chosen month', function (string $page) {
    $this->task->update(['start_date' => '2027-02-27 09:00', 'end_date' => '2027-03-02 09:00']);
    $this->foreignTask->update(['start_date' => '2027-02-10 09:00', 'end_date' => '2027-02-11 09:00']);
    Task::factory()->create(['title' => 'Some day', 'team_id' => $this->team->id, 'start_date' => null, 'end_date' => null]);

    foreach (['2027-02', '2027-03'] as $month) {
        $this->get($page::getUrl(['month' => $month]))
            ->assertOk()
            ->assertSee('Our task')
            ->assertSee('1 task without a date is not shown')
            ->assertDontSee('Some day')
            ->assertDontSee('Their secret task');
    }

    $this->get($page::getUrl(['month' => '2027-04']))->assertOk()->assertDontSee('Our task')->assertSee('No task is planned in April 2027.');
    $this->get($page::getUrl(['month' => '2027-13']))->assertOk()->assertSee(now()->format('F Y'));
})->with([[Calendar::class], [Timeline::class]]);

it('lets only members of the team manage a task', function () {
    expect($this->colleague->can('update', $this->task))->toBeTrue()
        ->and($this->outsider->can('view', $this->task))->toBeFalse()
        ->and($this->outsider->can('update', $this->task))->toBeFalse()
        ->and($this->outsider->can('delete', $this->task))->toBeFalse();
});
