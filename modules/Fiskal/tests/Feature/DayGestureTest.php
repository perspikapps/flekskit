<?php

namespace Modules\Fiskal\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Fiskal\Actions\CycleDayCountry;
use Modules\Fiskal\Actions\ToggleDayLock;
use Modules\Fiskal\Actions\ToggleDayTransport;
use Modules\Fiskal\Exceptions\DayLockedException;
use Modules\Fiskal\Exceptions\TransportSpanExceededException;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->france = Country::factory()->for($this->user)->create([
        'name' => 'France',
        'iso_code' => 'FR',
        'color' => '#2563EB',
        'sort_order' => 0,
    ]);

    $this->uk = Country::factory()->for($this->user)->create([
        'name' => 'United Kingdom',
        'iso_code' => 'GB',
        'color' => '#16A34A',
        'sort_order' => 1,
    ]);
});

it('cycles a day Grey to the first country, to the second, and back to Grey', function () {
    $cycle = new CycleDayCountry;

    expect($cycle->handle($this->user->id, '2026-03-10')->country_id)->toBe($this->france->id)
        ->and($cycle->handle($this->user->id, '2026-03-10')->country_id)->toBe($this->uk->id)
        ->and($cycle->handle($this->user->id, '2026-03-10')->country_id)->toBeNull();
});

it('keeps the transport flag while the country cycles', function () {
    (new ToggleDayTransport)->handle($this->user->id, '2026-03-10');

    $entry = (new CycleDayCountry)->handle($this->user->id, '2026-03-10');

    expect($entry->country_id)->toBe($this->france->id)
        ->and($entry->is_transport)->toBeTrue()
        ->and($entry->transport_group_id)->not->toBeNull();
});

it('refuses a tap on a locked day', function () {
    (new CycleDayCountry)->handle($this->user->id, '2026-03-10');
    (new ToggleDayLock)->handle($this->user->id, '2026-03-10');

    expect(fn () => (new CycleDayCountry)->handle($this->user->id, '2026-03-10'))
        ->toThrow(DayLockedException::class);
});

it('unlocks a locked day on a long press', function () {
    (new CycleDayCountry)->handle($this->user->id, '2026-03-10');
    (new ToggleDayLock)->handle($this->user->id, '2026-03-10');

    expect((new ToggleDayLock)->handle($this->user->id, '2026-03-10')->is_locked)->toBeFalse();
});

it('does not lock a Grey day, where the long press already means transport', function () {
    expect((new ToggleDayLock)->handle($this->user->id, '2026-03-10')->is_locked)->toBeFalse();
});

it('joins two adjacent transport days into one group', function () {
    $toggle = new ToggleDayTransport;

    $first = $toggle->handle($this->user->id, '2026-03-10');
    $second = $toggle->handle($this->user->id, '2026-03-11');

    expect($second->transport_group_id)->toBe($first->fresh()->transport_group_id);
});

it('refuses a third consecutive transport day', function () {
    $toggle = new ToggleDayTransport;

    $toggle->handle($this->user->id, '2026-03-10');
    $toggle->handle($this->user->id, '2026-03-11');

    expect(fn () => $toggle->handle($this->user->id, '2026-03-12'))
        ->toThrow(TransportSpanExceededException::class);
});

it('splits a two day group when one of its days drops transport', function () {
    $toggle = new ToggleDayTransport;

    $toggle->handle($this->user->id, '2026-03-10');
    $toggle->handle($this->user->id, '2026-03-11');
    $toggle->handle($this->user->id, '2026-03-10');

    $survivor = DayEntry::query()->forUser($this->user->id)->where('date', '2026-03-11')->first();
    $removed = DayEntry::query()->forUser($this->user->id)->where('date', '2026-03-10')->first();

    expect($removed->is_transport)->toBeFalse()
        ->and($removed->transport_group_id)->toBeNull()
        ->and($survivor->is_transport)->toBeTrue()
        ->and($survivor->transport_group_id)->not->toBe($removed->transport_group_id);
});

it('stores the date as a plain calendar date', function () {
    $entry = (new CycleDayCountry)->handle($this->user->id, '2026-03-10');

    expect($entry->fresh()->date)->toBe('2026-03-10');
});
