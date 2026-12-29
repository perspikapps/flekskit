<?php

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Skedulr\Actions\ListPlannedTasks;
use Modules\Skedulr\Models\Task;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('finds the tasks that touch a period', function (?string $start, ?string $end, bool $found) {
    Task::factory()->create(['start_date' => $start, 'end_date' => $end]);
    $month = CarbonImmutable::parse('2027-02-01');

    expect(app(ListPlannedTasks::class)->handle(Task::query(), $month, $month->endOfMonth()))->toHaveCount($found ? 1 : 0);
})->with([
    'inside' => ['2027-02-10 09:00', '2027-02-11 09:00', true],
    'over the whole month' => ['2027-01-10 09:00', '2027-03-11 09:00', true],
    'until the first moment' => ['2027-01-10 09:00', '2027-02-01 00:00', true],
    'from the last moment' => ['2027-02-28 23:59:59', '2027-03-11 09:00', true],
    'before' => ['2027-01-10 09:00', '2027-01-31 23:59:59', false],
    'after' => ['2027-03-01 00:00', '2027-03-02 09:00', false],
    'start only' => ['2027-02-10 09:00', null, true],
    'end only' => [null, '2027-02-10 09:00', true],
    'start only, another month' => ['2027-01-10 09:00', null, false],
    'no date' => [null, null, false],
]);

it('lists the earliest task first', function () {
    Task::factory()->create(['title' => 'Second', 'start_date' => null, 'end_date' => '2027-02-10 09:00']);
    Task::factory()->create(['title' => 'First', 'start_date' => '2027-02-09 09:00', 'end_date' => '2027-02-20 09:00']);
    $month = CarbonImmutable::parse('2027-02-01');

    expect(app(ListPlannedTasks::class)->handle(Task::query(), $month, $month->endOfMonth())->pluck('title')->all())->toBe(['First', 'Second']);
});
