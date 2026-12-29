<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Perspikapps\FilamentGithubApp\Pages\GithubConnectionsPage;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Http::fake();
    $this->withoutVite();

    $this->user = User::factory()->create();
    $this->user->forceFill(['is_admin' => true])->save();
    $this->actingAs($this->user->fresh());

    GithubApp::create(['id' => 1, 'name' => 'Any App', 'client_id' => 'client', 'client_secret' => 'secret', 'webhook_secret' => 'secret', 'private_key' => 'key']);
});

function turnTeamsOff(): void
{
    config(['jetstream.features' => []]);
}

it('offers every app and shows only the own accounts on the connections page', function () {
    turnTeamsOff();
    GithubTarget::create(['id' => 10, 'app_id' => 1, 'owner_id' => $this->user->id, 'github_target_type' => 'user', 'github_target_login' => 'own-account']);
    GithubTarget::create(['id' => 11, 'app_id' => 1, 'owner_id' => User::factory()->create()->id, 'github_target_type' => 'user', 'github_target_login' => 'foreign-account']);

    Livewire::test(GithubConnectionsPage::class)
        ->assertSee('Connect Any App')
        ->assertSee('own-account')
        ->assertDontSee('foreign-account')
        ->assertSee('Only you will see')
        ->assertDontSee('team');
});

it('shows the team visibility settings while teams are on', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ListGithubApps::class)->assertTableColumnVisible('visibility');
    Livewire::test(EditGithubApp::class, ['record' => 1])
        ->assertFormFieldIsVisible('visibility');
});

it('hides the team visibility settings while teams are off', function () {
    turnTeamsOff();
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->get('/admin/github-apps')->assertOk()->assertSee('Webhook Events');
    Livewire::test(ListGithubApps::class)->assertTableColumnHidden('visibility');
    Livewire::test(EditGithubApp::class, ['record' => 1])
        ->assertFormFieldIsHidden('visibility')
        ->assertFormFieldIsHidden('team_ids')
        ->call('save')
        ->assertHasNoFormErrors();
});
