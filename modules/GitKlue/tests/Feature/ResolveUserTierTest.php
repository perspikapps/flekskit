<?php

/**
 * ResolveUserTier tests
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Actions\ResolveUserTier;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('treats a user without an entitlement as free', function () {
    expect(app(ResolveUserTier::class)->handle(User::factory()->create()))->toBe(Tier::Free);
});

it('reads the granted tier', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();

    expect(app(ResolveUserTier::class)->handle($user))->toBe(Tier::Pro);
});
