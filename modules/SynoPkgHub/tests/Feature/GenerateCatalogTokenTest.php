<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\GenerateCatalogToken;
use Modules\SynoPkgHub\Models\CatalogToken;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a token and returns its plaintext value once', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();

    ['token' => $token, 'plainToken' => $plainToken] = (new GenerateCatalogToken)
        ->handle($team->id, $user->id, 'Office NAS');

    expect($token)->toBeInstanceOf(CatalogToken::class)
        ->and($token->team_id)->toBe($team->id)
        ->and($token->user_id)->toBe($user->id)
        ->and($token->name)->toBe('Office NAS')
        ->and($token->token_hash)->toBe(CatalogToken::hashToken($plainToken))
        ->and(CatalogToken::findByToken($plainToken)?->id)->toBe($token->id);
});

it('creates a token with no user when userId is null', function () {
    $team = Team::factory()->create();

    ['token' => $token] = (new GenerateCatalogToken)->handle($team->id, null, 'CLI Token');

    expect($token->user_id)->toBeNull();
});

it('uses the forced plaintext value instead of generating a random one', function () {
    $team = Team::factory()->create();

    ['token' => $token, 'plainToken' => $plainToken] = (new GenerateCatalogToken)
        ->handle($team->id, null, 'Forced Token', 'my-fixed-token-value');

    expect($plainToken)->toBe('my-fixed-token-value')
        ->and($token->token_hash)->toBe(CatalogToken::hashToken('my-fixed-token-value'))
        ->and(CatalogToken::findByToken('my-fixed-token-value')?->id)->toBe($token->id);
});
