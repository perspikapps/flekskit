<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

if (! browserReady()) {
    return;
}

beforeEach(function () {
    Http::fake();

    $this->admin = User::factory()->withPersonalTeam()->create(['name' => 'Alice Martin', 'email' => 'alice@example.com']);
    $this->admin->forceFill(['is_admin' => true])->save();
    $this->team = Team::factory()->create(['user_id' => $this->admin->id, 'name' => 'Release team', 'personal_team' => false]);
    Team::factory()->create(['user_id' => $this->admin->id, 'name' => 'Documentation team', 'personal_team' => false]);
    $this->actingAs($this->admin->fresh());

    openssl_pkey_export(openssl_pkey_new(), $privateKey);
    GithubApp::create([
        'id' => 1234, 'name' => 'FleksKit Packages', 'slug' => 'flekskit-packages', 'client_id' => 'Iv1.example',
        'client_secret' => 'client-secret-for-tests', 'webhook_secret' => 'webhook-secret-for-tests', 'private_key' => $privateKey,
    ]);
    $this->connect = function (): void {
        GithubTarget::create([
            'id' => 500, 'app_id' => 1234, 'owner_id' => $this->admin->id, 'github_target_type' => 'organization', 'github_target_login' => 'acme',
            'tenant_type' => $this->team->getMorphClass(), 'tenant_id' => $this->team->id,
        ]);
        GithubAppInstallation::create(['id' => 900, 'target_id' => 500, 'target_login' => 'acme', 'status' => 'active']);
        foreach (['backup-tools', 'a-package-with-a-rather-long-repository-name', 'media-server'] as $name) {
            GithubRepository::create(['installation_id' => 900, 'name' => $name, 'full_name' => "acme/{$name}"]);
        }
        GithubWebhookLog::forceCreate([
            'id' => 1, 'app_id' => 1234, 'installation_id' => 900, 'event_type' => 'release', 'delivery_id' => 'delivery-1',
            'payload' => ['action' => 'published', 'repository' => ['full_name' => 'acme/backup-tools']],
        ]);
    };
});

it('shows a connected account and its repositories', function (bool $dark) {
    ($this->connect)();

    $page = visit("/app/{$this->team->id}/github-connections");
    $page = ($dark ? $page->inDarkMode() : $page)
        ->assertSee('Everyone in Release team will see')
        ->assertSee('acme/backup-tools');

    capture($page, 'filament-github-app-app-connections'.($dark ? '-dark' : ''))
        // Every link and button of the page itself is large enough to tap.
        ->assertScript("[...document.querySelectorAll('.fi-page a')].every(a => a.getBoundingClientRect().height >= 44)");
})->with(['light' => false, 'dark' => true]);

it('invites a team without an account to connect one', function () {
    capture(
        visit("/app/{$this->team->id}/github-connections")
            ->assertSee('Connect FleksKit Packages')
            ->assertSee('No GitHub account connected yet'),
        'filament-github-app-app-connections-empty',
    );
});

it('tells a team that no app is open to it', function () {
    GithubApp::query()->update(['visibility' => 'private']);

    capture(
        visit("/app/{$this->team->id}/github-connections")
            ->assertSee('Ask an administrator')
            ->assertDontSee('Connect FleksKit Packages'),
        'filament-github-app-app-connections-no-app',
    );
});

it('opens the administrator screens', function (string $path, string $heading, string $screen) {
    ($this->connect)();

    capture(
        visit("/admin/{$path}")
            ->assertPathIs("/admin/{$path}")
            ->assertScript("document.querySelector('h1').innerText.trim()", $heading),
        "filament-github-app-admin-{$screen}",
    );
})->with([
    ['github-apps', 'GitHub Apps', 'apps'],
    ['github-targets', 'GitHub Targets', 'targets'],
    ['github-targets/500', 'View GitHub Target', 'target'],
    ['github-app-installations', 'GitHub App Installations', 'installations'],
    ['github-app-installations/900', 'View GitHub App Installation', 'installation'],
    ['github-repositories', 'GitHub Repositories', 'repositories'],
    ['github-webhook-events', 'GitHub Webhook Events', 'webhook-events'],
    ['github-webhook-events/1', 'View GitHub Webhook Event', 'webhook-event'],
]);

it('limits an app to chosen teams from its page', function () {
    app(SetGithubAppVisibility::class)->handle(1234, $this->team, true);

    $page = visit('/admin/github-apps/1234/edit')
        ->assertSee('Who can use this app')
        ->assertDontSee('With no team chosen, nobody can');

    $page = capture($page, 'filament-github-app-admin-app-open')
        ->select('[id="form.visibility"]', 'private')
        ->assertSee('With no team chosen, nobody can')
        ->assertSee('Release team');

    capture($page, 'filament-github-app-admin-app-limited')
        ->click('Save changes')
        ->assertPathIs('/admin/github-apps');

    // Changing the access must leave the masked secrets as they were.
    expect($app = GithubApp::find(1234))->visibility->toBe('private')
        ->and($app->getClientSecretDecrypted())->toBe('client-secret-for-tests')
        ->and($app->getWebhookSecretDecrypted())->toBe('webhook-secret-for-tests')
        ->and($app->getPrivateKeyDecrypted())->toContain('PRIVATE KEY')
        ->and(GithubApp::visibleForTenant($this->team)->count())->toBe(1);
});
