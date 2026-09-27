<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\KlickSplit\Actions\OpenPullRequest;
use Modules\KlickSplit\Tests\Support\Fixtures;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(fn () => Fixtures::boot());
afterEach(fn () => Fixtures::cleanup());

it('opens a pull request when none is open for the head branch', function () {
    $repository = Fixtures::repository('acme/lib');

    Http::fake([
        'api.github.com/repos/acme/lib/pulls?*' => Http::response([]),
        'api.github.com/repos/acme/lib/pulls' => Http::response(['html_url' => 'https://github.com/acme/lib/pull/1'], 201),
    ]);

    $url = app(OpenPullRequest::class)->handle($repository, 'klicksplit/sync', 'main', 'Title', 'Body');

    expect($url)->toBe('https://github.com/acme/lib/pull/1');

    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && str_contains($request->url(), 'head=acme%3Aklicksplit%2Fsync'));
});

it('updates the open pull request of the same head branch', function () {
    $repository = Fixtures::repository('acme/lib');

    Http::fake([
        'api.github.com/repos/acme/lib/pulls?*' => Http::response([['number' => 9]]),
        'api.github.com/repos/acme/lib/pulls/9' => Http::response(['html_url' => 'https://github.com/acme/lib/pull/9']),
    ]);

    $url = app(OpenPullRequest::class)->handle($repository, 'klicksplit/sync', 'main', 'New title', 'Body');

    expect($url)->toBe('https://github.com/acme/lib/pull/9');

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && $request['title'] === 'New title');
    Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
});

it('fails when GitHub rejects the pull request', function () {
    $repository = Fixtures::repository('acme/lib');

    Http::fake([
        'api.github.com/repos/acme/lib/pulls?*' => Http::response([]),
        'api.github.com/repos/acme/lib/pulls' => Http::response(['message' => 'Validation Failed'], 422),
    ]);

    app(OpenPullRequest::class)->handle($repository, 'klicksplit/sync', 'main', 'Title', 'Body');
})->throws(RuntimeException::class, 'HTTP 422');
