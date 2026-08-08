<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\RevokeCatalogAccess;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('disables a grant without deleting it', function () {
    $grant = CatalogGrant::factory()->create(['enabled' => true]);

    (new RevokeCatalogAccess)->handle($grant);

    expect($grant->fresh()->enabled)->toBeFalse()
        ->and(CatalogGrant::find($grant->id))->not->toBeNull();
});
