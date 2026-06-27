<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Models\CatalogToken;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lets the team owner see every token for the team', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    CatalogToken::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id]);
    CatalogToken::factory()->create(['team_id' => $team->id, 'user_id' => $member->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    expect(CatalogTokenResource::getEloquentQuery()->count())->toBe(2);
});

it('restricts a non-owner member to only the tokens they personally generated', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    CatalogToken::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id]);
    $memberToken = CatalogToken::factory()->create(['team_id' => $team->id, 'user_id' => $member->id]);

    $this->actingAs($member);
    Filament::setTenant($team);

    $visible = CatalogTokenResource::getEloquentQuery()->get();

    expect($visible)->toHaveCount(1)
        ->and($visible->first()->id)->toBe($memberToken->id);
});

it('shows the plaintext token only at generation time, persisting only its hash', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    CatalogTokenResource::generateAction()->data(['name' => 'Office NAS'])->call();

    $token = CatalogToken::where('team_id', $team->id)->first();

    expect($token)->not->toBeNull()
        ->and($token->name)->toBe('Office NAS')
        ->and($token->token_hash)->not->toBeNull()
        ->and(strlen($token->token_hash))->toBe(64);
});

it('immediately invalidates a token once it is revoked (soft-deleted)', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();

    $token = CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    expect(CatalogToken::findByToken($plainToken))->not->toBeNull();

    $token->delete();

    expect(CatalogToken::findByToken($plainToken))->toBeNull();
});
