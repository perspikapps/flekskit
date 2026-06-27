<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\CatalogToken;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('hashes the plaintext token rather than storing it', function () {
    $plainToken = CatalogToken::generateToken();

    $token = CatalogToken::factory()->withPlainToken($plainToken)->create();

    expect($token->token_hash)->toBe(hash('sha256', $plainToken))
        ->and($token->token_hash)->not->toBe($plainToken);
});

it('finds an active token by its plaintext value', function () {
    $plainToken = CatalogToken::generateToken();
    $token = CatalogToken::factory()->withPlainToken($plainToken)->create();

    $found = CatalogToken::findByToken($plainToken);

    expect($found)->not->toBeNull()
        ->and($found->id)->toBe($token->id);
});

it('does not find a soft-deleted token', function () {
    $plainToken = CatalogToken::generateToken();
    $token = CatalogToken::factory()->withPlainToken($plainToken)->create();
    $token->delete();

    expect(CatalogToken::findByToken($plainToken))->toBeNull();
});

it('belongs to a team and a user', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();

    $token = CatalogToken::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
    ]);

    expect($token->team->id)->toBe($team->id)
        ->and($token->user->id)->toBe($user->id);
});
