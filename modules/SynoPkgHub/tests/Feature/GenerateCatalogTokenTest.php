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
