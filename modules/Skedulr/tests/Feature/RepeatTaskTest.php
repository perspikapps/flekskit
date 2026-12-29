<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Actions\CompleteTask;
use Modules\Skedulr\Actions\RepeatTask;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function repeatingTask(string $freq, string $start, array $attributes = []): Task
{
    return Task::factory()->pending()->create([
        'title' => 'Backup',
        'start_date' => $start,
        'end_date' => null,
        'recurrence_rules' => ['freq' => $freq],
        ...$attributes,
    ]);
}

it('creates the next task when one is completed', function (string $freq, string $start, string $next) {
    $task = repeatingTask($freq, $start);

    app(CompleteTask::class)->handle($task);

    expect(Task::count())->toBe(2)
        ->and(Task::latest('id')->first())
        ->title->toBe('Backup')
        ->status->toBe(Task::STATUS_PENDING)
        ->start_date->toDateTimeString()->toBe($next)
        ->end_date->toBeNull()
        ->recurrence_rules->freq->toBe($freq);
})->with([
    'daily, over a year end' => [Task::REPEAT_DAILY, '2026-12-31 09:00:00', '2027-01-01 09:00:00'],
    'weekly' => [Task::REPEAT_WEEKLY, '2027-01-27 09:00:00', '2027-02-03 09:00:00'],
    'monthly' => [Task::REPEAT_MONTHLY, '2027-01-15 09:00:00', '2027-02-15 09:00:00'],
]);

it('returns to the last day after a short month', function () {
    $task = repeatingTask(Task::REPEAT_MONTHLY, '2027-01-31 09:00:00');
    $dates = [];

    foreach (range(1, 4) as $ignored) {
        app(CompleteTask::class)->handle($task);
        $task = Task::latest('id')->first();
        $dates[] = $task->start_date->toDateString();
    }

    expect($dates)->toBe(['2027-02-28', '2027-03-31', '2027-04-30', '2027-05-31']);
});

it('follows a task that was moved to another day', function () {
    $task = repeatingTask(Task::REPEAT_MONTHLY, '2027-02-05 09:00:00', ['recurrence_rules' => ['freq' => Task::REPEAT_MONTHLY, 'bymonthday' => 31]]);

    app(CompleteTask::class)->handle($task);

    expect(Task::latest('id')->first()->start_date->toDateString())->toBe('2027-03-05');
});

it('moves every date by the same number of days and leaves the dependency', function () {
    $first = Task::factory()->completed()->create();
    $task = repeatingTask(Task::REPEAT_WEEKLY, '2027-01-04 09:00:00', [
        'end_date' => '2027-01-06 17:00:00',
        'max_end_date' => '2027-01-07 17:00:00',
        'depends_on_task_id' => $first->id,
    ]);

    app(CompleteTask::class)->handle($task);

    expect(Task::latest('id')->first())
        ->end_date->toDateTimeString()->toBe('2027-01-13 17:00:00')
        ->max_end_date->toDateTimeString()->toBe('2027-01-14 17:00:00')
        ->depends_on_task_id->toBeNull();
});

it('repeats up to and including the last date', function (string $until, int $count) {
    app(CompleteTask::class)->handle(repeatingTask(Task::REPEAT_WEEKLY, '2027-01-04 09:00:00', ['recurrence_end' => $until]));

    expect(Task::count())->toBe($count);
})->with([
    'on the next date' => ['2027-01-11', 2],
    'the day before' => ['2027-01-10', 1],
]);

it('creates one next task at most', function () {
    $task = repeatingTask(Task::REPEAT_DAILY, '2027-01-04 09:00:00');

    app(CompleteTask::class)->handle($task);
    $task->update(['status' => Task::STATUS_PENDING]);
    app(CompleteTask::class)->handle($task);

    expect(Task::count())->toBe(2);
});

it('leaves a task that is not completed or does not repeat', function () {
    app(CompleteTask::class)->handle(repeatingTask('', '2027-01-04 09:00:00', ['recurrence_rules' => null]));

    expect(app(RepeatTask::class)->handle(repeatingTask(Task::REPEAT_DAILY, '2027-01-04 09:00:00')))->toBeNull()
        ->and(Task::count())->toBe(2);
});
