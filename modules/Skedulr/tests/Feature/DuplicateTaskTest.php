<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Actions\DuplicateTask;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('copies a completed task as new pending work with its own calendar UID', function () {
    $task = Task::factory()->completed()->create([
        'title' => 'Prepare the release',
        'team_id' => Team::factory(),
        'ics_uid' => 'original-uid',
    ]);

    $copy = app(DuplicateTask::class)->handle($task)->fresh();

    expect($copy)
        ->id->not->toBe($task->id)
        ->title->toBe('Prepare the release')
        ->team_id->toBe($task->team_id)
        ->status->toBe(Task::STATUS_PENDING)
        ->progress_percentage->toBe(0)
        ->completed_at->toBeNull()
        ->ics_uid->not->toBeNull()
        ->ics_uid->not->toBe('original-uid');
});
