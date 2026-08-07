<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\CatalogToken;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('generates a token with a random value and prints it', function () {
    $team = Team::factory()->create();

    $this->artisan('synopkghub:generate-token', [
        'team_id' => $team->id,
        'name' => 'CLI Token',
    ])->assertSuccessful();

    $token = CatalogToken::where('team_id', $team->id)->where('name', 'CLI Token')->first();

    expect($token)->not->toBeNull()
        ->and($token->user_id)->toBeNull();
});

it('forces the plaintext token value via --token', function () {
    $team = Team::factory()->create();

    $this->artisan('synopkghub:generate-token', [
        'team_id' => $team->id,
        'name' => 'Forced Token',
        '--token' => 'dev-fixed-token-123',
    ])->assertSuccessful();

    expect(CatalogToken::findByToken('dev-fixed-token-123')?->name)->toBe('Forced Token');
});

it('associates the token with a user via --user_id', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();

    $this->artisan('synopkghub:generate-token', [
        'team_id' => $team->id,
        'name' => 'User Token',
        '--user_id' => $user->id,
    ])->assertSuccessful();

    $token = CatalogToken::where('team_id', $team->id)->where('name', 'User Token')->first();

    expect($token->user_id)->toBe($user->id);
});

it('fails when the team does not exist', function () {
    $this->artisan('synopkghub:generate-token', [
        'team_id' => 999999,
        'name' => 'Ghost Token',
    ])->assertFailed();
});
