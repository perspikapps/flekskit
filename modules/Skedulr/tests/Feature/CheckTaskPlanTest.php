<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Actions\CheckTaskPlan;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->plan = fn (array $attributes = []): Task => Task::factory()->create([
        'start_date' => null,
        'end_date' => null,
        'depends_on_task_id' => null,
        'status' => Task::STATUS_PENDING,
        ...$attributes,
    ]);
    $this->faults = fn (Task $task): array => array_keys(app(CheckTaskPlan::class)->handle($task));
});

it('refuses only an end before the start', function (?string $start, ?string $end, array $faults) {
    expect(($this->faults)(new Task(['start_date' => $start, 'end_date' => $end])))->toBe($faults);
})->with([
    'end after start' => ['2027-01-10 09:00', '2027-01-10 10:00', []],
    'same moment' => ['2027-01-10 09:00', '2027-01-10 09:00', []],
    'no start' => [null, '2027-01-10 09:00', []],
    'no end' => ['2027-01-10 09:00', null, []],
    'end before start' => ['2027-01-10 09:00', '2027-01-10 08:59', ['end_date']],
]);

it('refuses to repeat without a date or to stop before the task', function (?string $start, ?string $until, array $faults) {
    $task = new Task(['start_date' => $start, 'recurrence_rules' => ['freq' => Task::REPEAT_DAILY], 'recurrence_end' => $until]);

    expect(($this->faults)($task))->toBe($faults);
})->with([
    'no date' => [null, null, ['recurrence_rules.freq']],
    'no last date' => ['2027-01-10 09:00', null, []],
    'stops the same day' => ['2027-01-10 09:00', '2027-01-10', []],
    'stops before' => ['2027-01-10 09:00', '2027-01-09', ['recurrence_end']],
]);

it('refuses a circular dependency', function () {
    $first = ($this->plan)();
    $second = ($this->plan)(['depends_on_task_id' => $first->id]);
    $third = ($this->plan)(['depends_on_task_id' => $second->id]);
    $other = ($this->plan)();

    expect(($this->faults)($first->fill(['depends_on_task_id' => $other->id])))->toBe([])
        ->and(($this->faults)($first->fill(['depends_on_task_id' => $first->id])))->toBe(['depends_on_task_id'])
        ->and(($this->faults)($first->fill(['depends_on_task_id' => $third->id])))->toBe(['depends_on_task_id']);

    $second->delete();
    expect(($this->faults)($first))->toBe(['depends_on_task_id']);
});

it('ends on a loop that is already stored', function () {
    $first = ($this->plan)();
    $second = ($this->plan)(['depends_on_task_id' => $first->id]);
    $first->update(['depends_on_task_id' => $second->id]);

    expect(($this->faults)(($this->plan)()->fill(['depends_on_task_id' => $first->id])))->toBe([]);
});

it('refuses to start a task before the one it depends on is completed', function (string $status, array $faults) {
    $first = ($this->plan)();
    $second = ($this->plan)(['depends_on_task_id' => $first->id])->fill(['status' => $status]);

    expect(($this->faults)($second))->toBe($faults);

    $first->update(['status' => Task::STATUS_COMPLETED]);
    expect(($this->faults)($second))->toBe([]);
})->with([
    [Task::STATUS_ACCEPTED, []],
    [Task::STATUS_IN_PROGRESS, ['status']],
    [Task::STATUS_COMPLETED, ['status']],
]);

it('lets a started task change when its dependency is reopened or deleted', function () {
    $first = ($this->plan)();
    $second = ($this->plan)(['depends_on_task_id' => $first->id, 'status' => Task::STATUS_IN_PROGRESS]);

    expect(($this->faults)($second->fill(['title' => 'Renamed'])))->toBe([]);

    $first->delete();
    expect(($this->faults)($second->fill(['status' => Task::STATUS_COMPLETED])))->toBe([]);
});
