<?php

/**
 * AddRepository tests
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Actions\AddRepository;
use Modules\GitKlue\Models\Entitlement;
use Modules\GitKlue\Models\Repo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('grants the first repository for free', function () {
    $repo = app(AddRepository::class)->handle(User::factory()->create(), 'octocat', 'hello-world');

    expect($repo->is_first_free)->toBeTrue()
        ->and($repo->paid)->toBeFalse();
});

it('records subsequent repositories as locked', function () {
    $user = User::factory()->create();
    $action = app(AddRepository::class);

    $action->handle($user, 'octocat', 'first');
    $second = $action->handle($user, 'octocat', 'second');

    expect($second->is_first_free)->toBeFalse()
        ->and($second->paid)->toBeFalse();
});

it('unlocks every repository immediately for pro', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();
    $action = app(AddRepository::class);

    $action->handle($user, 'octocat', 'first');
    $second = $action->handle($user, 'octocat', 'second');

    expect($second->paid)->toBeTrue();
});

it('stores the GitHub metadata it is given', function () {
    $repo = app(AddRepository::class)->handle(
        User::factory()->create(),
        'octocat',
        'hello-world',
        ['id' => 1296269, 'default_branch' => 'main', 'private' => true],
    );

    expect($repo->github_id)->toBe(1296269)
        ->and($repo->default_branch)->toBe('main')
        ->and($repo->is_private)->toBeTrue();
});

it('is idempotent for a repository already connected', function () {
    $user = User::factory()->create();
    $action = app(AddRepository::class);

    $action->handle($user, 'octocat', 'hello-world');
    $again = $action->handle($user, 'octocat', 'hello-world', ['default_branch' => 'trunk']);

    expect(Repo::query()->ownedBy($user)->count())->toBe(1)
        ->and($again->default_branch)->toBe('trunk')
        ->and($again->is_first_free)->toBeTrue();
});

it('gives each user their own free slot', function () {
    $first = app(AddRepository::class)->handle(User::factory()->create(), 'octocat', 'shared');
    $second = app(AddRepository::class)->handle(User::factory()->create(), 'octocat', 'shared');

    expect($first->is_first_free)->toBeTrue()
        ->and($second->is_first_free)->toBeTrue();
});
