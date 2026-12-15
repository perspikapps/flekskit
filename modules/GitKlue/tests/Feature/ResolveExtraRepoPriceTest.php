<?php

/**
 * ResolveExtraRepoPrice tests
 *
 * @description The extra-repo price is derived from the buyer's tier on the
 *              server; these tests pin each tier's amount.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Actions\ResolveExtraRepoPrice;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('charges two euro on the free tier', function () {
    $price = app(ResolveExtraRepoPrice::class)->handle(User::factory()->create());

    expect($price['amount_cents'])->toBe(200)
        ->and($price['currency'])->toBe('EUR')
        ->and($price['purchasable'])->toBeTrue();
});

it('halves the price on hobby', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->hobby()->create();

    expect(app(ResolveExtraRepoPrice::class)->handle($user)['amount_cents'])->toBe(100);
});

it('sells nothing extra to pro, which already has unlimited repositories', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();

    $price = app(ResolveExtraRepoPrice::class)->handle($user);

    expect($price['amount_cents'])->toBe(0)
        ->and($price['purchasable'])->toBeFalse()
        ->and($price['tier'])->toBe(Tier::Pro);
});
