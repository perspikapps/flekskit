<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Perspikapps\FilamentFlyio\Pages\FlyTokenPage;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->team = Team::factory()->create(['user_id' => $this->owner->id]);
    $this->actingAs($this->owner);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($this->team);
});

it('lets the tenant owner connect the team Fly.io account', function () {
    Livewire::test(FlyTokenPage::class)
        ->assertSee('No Fly.io account connected')
        ->assertActionVisible('connect')
        ->assertActionHidden('update')
        ->callAction('connect', data: [
            'name' => 'Acme prod',
            'org_slug' => 'acme',
            'api_token' => 'FlyV1 fm2_secret',
            'region' => 'cdg',
            'network' => 'flycast',
            'is_active' => true,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Fly.io account connected');

    expect(FlyAccount::sole())
        ->isOwnedBy($this->team)->toBeTrue()
        ->api_token->toBe('FlyV1 fm2_secret')
        ->network->toBe('flycast');
});

it('shows only token configuration, never the token or infrastructure', function () {
    FlyAccount::factory()->ownedBy($this->team)->create(['name' => 'Acme', 'api_token' => 'FlyV1 very-secret']);

    Livewire::test(FlyTokenPage::class)
        ->assertSee('Acme')
        ->assertSee('Stored encrypted')
        ->assertDontSee('very-secret')
        ->assertDontSee('Machines')
        ->assertActionVisible('update')
        ->assertActionVisible('testConnection')
        ->assertActionVisible('deleteAccount')
        ->assertActionHidden('connect');
});

it('keeps the token when updated with a blank one', function () {
    $account = FlyAccount::factory()->ownedBy($this->team)->create(['api_token' => 'tok-1']);

    Livewire::test(FlyTokenPage::class)
        ->callAction('update', data: ['name' => 'Renamed', 'org_slug' => 'acme-2', 'api_token' => ''])
        ->assertHasNoActionErrors();

    expect($account->fresh())->name->toBe('Renamed')->org_slug->toBe('acme-2')->api_token->toBe('tok-1')
        ->and($account->fresh()->isOwnedBy($this->team))->toBeTrue();
});

it('tests and removes the account', function () {
    $account = FlyAccount::factory()->ownedBy($this->team)->create();
    Http::fake(['*' => Http::response(['apps' => []])]);

    Livewire::test(FlyTokenPage::class)
        ->callAction('testConnection')
        ->assertNotified('Connection works')
        ->callAction('deleteAccount')
        ->assertNotified();

    expect(FlyAccount::find($account->id))->toBeNull();
});

it('never shows another tenant\'s account', function () {
    FlyAccount::factory()->ownedBy(Team::factory()->create())->create(['name' => 'Foreign']);

    Livewire::test(FlyTokenPage::class)->assertDontSee('Foreign')->assertSee('No Fly.io account connected');
});

it('is limited to the tenant owner', function () {
    $this->actingAs(User::factory()->create());

    expect(FlyTokenPage::canAccess())->toBeFalse();
    Livewire::test(FlyTokenPage::class)->assertForbidden();
});
