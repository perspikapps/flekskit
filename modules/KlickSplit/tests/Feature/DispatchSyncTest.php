<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\KlickSplit\Actions\DispatchSync;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Jobs\RunSync;
use Modules\KlickSplit\Models\Mapping;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('records a queued run and dispatches it on the klicksplit queue', function () {
    Queue::fake();
    $mapping = Mapping::factory()->create();

    $run = app(DispatchSync::class)->handle($mapping, Direction::Split, Trigger::Push, 'refs/heads/main', str_repeat('a', 40));

    expect($run->status)->toBe(RunStatus::Queued)
        ->and($run->direction)->toBe(Direction::Split)
        ->and($run->trigger)->toBe(Trigger::Push)
        ->and($run->source_sha)->toBe(str_repeat('a', 40));

    Queue::assertPushedOn('klicksplit', RunSync::class, fn (RunSync $job) => $job->syncRunId === $run->id
        && $job->monorepoId === $mapping->monorepo_id);
});

it('refuses a two-way run', function () {
    app(DispatchSync::class)->handle(Mapping::factory()->create(), Direction::Both, Trigger::Manual);
})->throws(InvalidArgumentException::class);
