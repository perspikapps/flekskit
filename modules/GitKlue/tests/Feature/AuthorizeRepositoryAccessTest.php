<?php

/**
 * AuthorizeRepositoryAccess tests
 *
 * @description The paywall is enforced here, server-side, for every read.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Actions\AuthorizeRepositoryAccess;
use Modules\GitKlue\Exceptions\RepositoryLocked;
use Modules\GitKlue\Models\Entitlement;
use Modules\GitKlue\Models\Repo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('allows the free repository', function () {
    $user = User::factory()->create();
    Repo::factory()->for($user)->free()->create(['owner' => 'octocat', 'name' => 'hello-world']);

    expect(app(AuthorizeRepositoryAccess::class)->handle($user, 'octocat', 'hello-world'))
        ->toBeInstanceOf(Repo::class);
});

it('allows a purchased repository', function () {
    $user = User::factory()->create();
    Repo::factory()->for($user)->paid()->create(['owner' => 'octocat', 'name' => 'paid-repo']);

    expect(app(AuthorizeRepositoryAccess::class)->handle($user, 'octocat', 'paid-repo')->paid)->toBeTrue();
});

it('refuses a locked repository', function () {
    $user = User::factory()->create();
    Repo::factory()->for($user)->create(['owner' => 'octocat', 'name' => 'locked']);

    expect(fn () => app(AuthorizeRepositoryAccess::class)->handle($user, 'octocat', 'locked'))
        ->toThrow(RepositoryLocked::class);
});

it('allows any connected repository for pro', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();
    Repo::factory()->for($user)->create(['owner' => 'octocat', 'name' => 'locked-for-others']);

    expect(app(AuthorizeRepositoryAccess::class)->handle($user, 'octocat', 'locked-for-others'))
        ->toBeInstanceOf(Repo::class);
});

it('refuses a repository connected by another user', function () {
    $owner = User::factory()->create();
    Repo::factory()->for($owner)->free()->create(['owner' => 'octocat', 'name' => 'not-yours']);

    expect(fn () => app(AuthorizeRepositoryAccess::class)->handle(User::factory()->create(), 'octocat', 'not-yours'))
        ->toThrow(RepositoryLocked::class);
});
