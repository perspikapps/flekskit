<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Skedulr\Actions\CompleteTask;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('marks a task as completed', function () {
    $task = Task::factory()->inProgress()->create();

    app(CompleteTask::class)->handle($task);

    expect($task->fresh())
        ->status->toBe(Task::STATUS_COMPLETED)
        ->progress_percentage->toBe(100)
        ->completed_at->not->toBeNull();
});

it('keeps the completion date of a task that is already completed', function () {
    $task = Task::factory()->completed()->create(['completed_at' => '2026-01-02 03:04:05']);

    app(CompleteTask::class)->handle($task);

    expect($task->fresh()->completed_at->toDateTimeString())->toBe('2026-01-02 03:04:05');
});

it('refuses a task that waits for another one', function () {
    $first = Task::factory()->inProgress()->create();
    $second = Task::factory()->inProgress()->create(['depends_on_task_id' => $first->id]);

    expect(fn () => app(CompleteTask::class)->handle($second))->toThrow(ValidationException::class)
        ->and($second->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);

    app(CompleteTask::class)->handle($first);
    app(CompleteTask::class)->handle($second);

    expect($second->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});
