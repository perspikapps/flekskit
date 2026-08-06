<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\BuildCatalogAccessLink;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('builds a catalog url containing the plaintext token', function () {
    $url = (new BuildCatalogAccessLink)->handle('a-plain-token');

    expect($url)->toContain('a-plain-token')
        ->and($url)->toBe(route('synopkghub.synopkg.catalog', ['token' => 'a-plain-token']));
});
