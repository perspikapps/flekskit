<?php

/**
 * ListRepositoryWorkflows and DispatchRepositoryWorkflow tests
 *
 * @description The workflow toolbar is Pro-only and the entitlement is
 *              re-checked in the Action before anything reaches GitHub.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\DispatchRepositoryWorkflow;
use Modules\GitKlue\Actions\ListRepositoryWorkflows;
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
        '*/actions/workflows*' => Http::response([
            'total_count' => 1,
            'workflows' => [
                ['id' => 161335, 'name' => 'Deploy', 'path' => '.github/workflows/deploy.yml',
                    'state' => 'active', 'html_url' => 'https://github.com/octocat/hello-world/actions'],
            ],
        ], 200, TestSupport::rateLimitHeaders()),
        '*/dispatches' => Http::response([], 204, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);
});

it('refuses to list workflows below pro', function () {
    Entitlement::factory()->for($this->user)->hobby()->create();

    expect(fn () => app(ListRepositoryWorkflows::class)->handle($this->user, 'octocat', 'hello-world'))
        ->toThrow(FeatureNotAvailable::class);
});

it('lists workflows for pro', function () {
    Entitlement::factory()->for($this->user)->pro()->create();

    $workflows = app(ListRepositoryWorkflows::class)->handle($this->user, 'octocat', 'hello-world');

    expect($workflows)->toHaveCount(1)
        ->and($workflows->first()['name'])->toBe('Deploy');
});

it('refuses to dispatch below pro', function () {
    expect(fn () => app(DispatchRepositoryWorkflow::class)->handle($this->user, 'octocat', 'hello-world', 161335, 'main'))
        ->toThrow(FeatureNotAvailable::class);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'dispatches'));
});

it('dispatches a workflow run on the chosen branch for pro', function () {
    Entitlement::factory()->for($this->user)->pro()->create();

    $dispatched = app(DispatchRepositoryWorkflow::class)
        ->handle($this->user, 'octocat', 'hello-world', 161335, 'develop');

    expect($dispatched)->toBeTrue();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'workflows/161335/dispatches')
        && $request['ref'] === 'develop');
});
