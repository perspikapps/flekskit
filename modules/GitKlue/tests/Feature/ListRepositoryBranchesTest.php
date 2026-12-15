<?php

/**
 * ListRepositoryBranches tests
 *
 * @description Branch filtering is a Hobby feature, enforced in the Action.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\ListRepositoryBranches;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Models\Entitlement;
use Modules\GitKlue\Models\Repo;
use Modules\GitKlue\Tests\TestSupport;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = TestSupport::connectedUser();
    Repo::factory()->for($this->user)->free()->create(['owner' => 'octocat', 'name' => 'hello-world']);

    Http::fake([
        '*/branches*' => Http::response([
            ['name' => 'main', 'commit' => ['sha' => 'aaa'], 'protected' => true],
            ['name' => 'feature/graph', 'commit' => ['sha' => 'bbb'], 'protected' => false],
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);
});

it('lists branches for any tier', function () {
    $branches = app(ListRepositoryBranches::class)->handle($this->user, 'octocat', 'hello-world');

    expect($branches->pluck('name')->all())->toBe(['main', 'feature/graph']);
});

it('refuses a branch filter on the free tier', function () {
    expect(fn () => app(ListRepositoryBranches::class)->handle($this->user, 'octocat', 'hello-world', 'feat'))
        ->toThrow(FeatureNotAvailable::class);
});

it('applies the branch filter on hobby', function () {
    Entitlement::factory()->for($this->user)->hobby()->create();

    $branches = app(ListRepositoryBranches::class)->handle($this->user, 'octocat', 'hello-world', 'FEAT');

    expect($branches->pluck('name')->all())->toBe(['feature/graph']);
});
