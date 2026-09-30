<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Perspikapps\KlickNative\Actions\StoreDeviceCredentials;
use Perspikapps\KlickNative\Client\ApiClient;
use Perspikapps\KlickNative\Client\Exceptions\OfflineException;
use Perspikapps\KlickNative\Client\Exceptions\UpgradeRequiredException;
use Perspikapps\KlickNative\Support\RequestSignature;
use Perspikapps\KlickNative\Testing\InteractsWithMobileSurface;
use Tests\TestCase;

uses(TestCase::class, InteractsWithMobileSurface::class);

beforeEach(function () {
    $this->capabilities = $this->bootMobileSurface();
    config()->set('klick-native.api.base_url', 'https://fleet.test');
    app(StoreDeviceCredentials::class)->handle(['access_token' => '1|access', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 'device-secret']);
});

afterEach(fn () => $this->restoreServerSurface());

it('signs writes so the server verifier accepts them', function () {
    Http::fake(['fleet.test/*' => Http::response(['ok' => true], 201)]);

    app(ApiClient::class)->post('/telematik/trips?b=2&a=1', ['uuid' => 'x']);

    Http::assertSent(function (Request $request) {
        $url = parse_url($request->url());
        $canonical = RequestSignature::canonical('POST', $url['path'], $url['query'], $request->header('X-KN-Timestamp')[0], $request->header('X-KN-Nonce')[0], $request->body());

        return RequestSignature::verify('device-secret', $canonical, $request->header('X-KN-Signature')[0])
            && $request->header('X-KN-Device')[0] === $this->capabilities->deviceInfo()->info()->uuid
            && $request->header('X-KN-App-Version')[0] === '1.0.0';
    });
});

it('caches reads with ETags and serves them offline', function () {
    Http::fakeSequence('fleet.test/api/v1/me')
        ->push(['name' => 'Alex'], 200, ['ETag' => '"v1"'])
        ->push('', 304)
        ->pushFailedConnection();

    $client = app(ApiClient::class);
    $fresh = $client->get('/me');
    $revalidated = $client->get('/me');
    $offline = $client->get('/me');

    expect($fresh->data)->toBe(['name' => 'Alex'])->and($fresh->fromCache)->toBeFalse()
        ->and($revalidated->fromCache)->toBeTrue()->and($revalidated->data)->toBe(['name' => 'Alex'])
        ->and($offline->stale)->toBeTrue()->and($offline->data)->toBe(['name' => 'Alex']);

    Http::assertSent(fn (Request $r) => $r->hasHeader('If-None-Match', '"v1"'));
});

it('fails offline when nothing is cached', function () {
    Http::fake(['fleet.test/*' => Http::failedConnection()]);

    app(ApiClient::class)->get('/me');
})->throws(OfflineException::class);

it('surfaces the store link when an upgrade is required', function () {
    Http::fake(['fleet.test/*' => Http::response(['error' => ['code' => 'upgrade_required', 'store_url' => 'https://store.test/app']], 426)]);

    try {
        app(ApiClient::class)->get('/me');
        $this->fail('Expected an upgrade exception.');
    } catch (UpgradeRequiredException $e) {
        expect($e->storeUrl())->toBe('https://store.test/app');
    }
});
