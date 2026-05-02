<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource\Pages\ListCatalogTokens;
use Modules\SynoPkgHub\Models\CatalogToken;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('team owner sees all tokens for their team', function () {
    $owner = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $member = User::factory()->create(['is_admin' => false]);
    $team = $owner->currentTeam;
    $team->users()->attach($member, ['role' => 'member']);

    $ownerToken = CatalogToken::factory()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'name' => 'Owner Token',
    ]);

    $memberToken = CatalogToken::factory()->create([
        'team_id' => $team->id,
        'user_id' => $member->id,
        'name' => 'Member Token',
    ]);

    Auth::login($owner);
    Filament::setTenant($team);

    $ids = CatalogTokenResource::getEloquentQuery()->pluck('id');

    expect($ids)->toContain($ownerToken->id)
        ->toContain($memberToken->id);
});

it('regular member only sees their own tokens', function () {
    $owner = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $member = User::factory()->create(['is_admin' => false]);
    $team = $owner->currentTeam;
    $team->users()->attach($member, ['role' => 'member']);

    $ownerToken = CatalogToken::factory()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'name' => 'Owner Token',
    ]);

    $memberToken = CatalogToken::factory()->create([
        'team_id' => $team->id,
        'user_id' => $member->id,
        'name' => 'Member Token',
    ]);

    Auth::login($member);
    Filament::setTenant($team);

    $ids = CatalogTokenResource::getEloquentQuery()->pluck('id');

    expect($ids)->toContain($memberToken->id)
        ->not->toContain($ownerToken->id);
});

it('tokens from other teams are never returned', function () {
    $owner = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $team = $owner->currentTeam;

    $otherTeam = Team::factory()->create();
    $tokenForOtherTeam = CatalogToken::factory()->create([
        'team_id' => $otherTeam->id,
        'user_id' => $owner->id,
        'name' => 'Other Team Token',
    ]);

    Auth::login($owner);
    Filament::setTenant($team);

    $ids = CatalogTokenResource::getEloquentQuery()->pluck('id');

    expect($ids)->not->toContain($tokenForOtherTeam->id);
});

it('generate token action creates a hashed token for the current team', function () {
    $owner = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $team = $owner->currentTeam;

    Auth::login($owner);
    Filament::setTenant($team);

    Livewire::actingAs($owner)
        ->test(ListCatalogTokens::class)
        ->callAction('generateToken', data: ['name' => 'My NAS'])
        ->assertHasNoErrors();

    $token = CatalogToken::where('team_id', $team->id)->first();

    expect($token)->not->toBeNull()
        ->and($token->name)->toBe('My NAS')
        ->and($token->user_id)->toBe($owner->id)
        ->and($token->token_hash)->toHaveLength(64); // SHA-256 hex
});

it('generated token is stored as sha256 hash and not as plain text', function () {
    $owner = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $team = $owner->currentTeam;

    Auth::login($owner);
    Filament::setTenant($team);

    Livewire::actingAs($owner)
        ->test(ListCatalogTokens::class)
        ->callAction('generateToken', data: ['name' => 'My NAS'])
        ->assertHasNoErrors();

    $token = CatalogToken::first();

    // The hash is 64 hex chars (SHA-256)
    expect($token->token_hash)->toMatch('/^[a-f0-9]{64}$/');
    // Sanity: the hash length equals 64 which is also the plain-token length,
    // but they are different strings (hex vs random alphanumeric)
    expect(ctype_xdigit($token->token_hash))->toBeTrue();
});
