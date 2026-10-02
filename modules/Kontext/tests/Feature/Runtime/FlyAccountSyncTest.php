<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Actions\Runtime\CheckRuntimeHost;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Perspikapps\LaravelFlyio\Actions\DeleteFlyAccount;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a fly runtime host for team and platform accounts', function () {
    $team = Team::factory()->create();

    $teamAccount = FlyAccount::factory()->ownedBy($team)->private()->create(['name' => 'Acme', 'region' => 'ams']);
    $platformAccount = FlyAccount::factory()->create(['name' => 'Platform']);
    FlyAccount::factory()->ownedBy(User::factory()->create())->create();

    expect(RuntimeHost::count())->toBe(2);

    expect(RuntimeHost::where('fly_account_id', $teamAccount->id)->sole())
        ->team_id->toBe($team->id)
        ->driver->toBe(DriverType::Fly)
        ->name->toBe('Acme')
        ->region->toBe('ams')
        ->network->toBe('flycast')
        ->max_containers->toBe(20)
        ->is_active->toBeTrue()
        ->and(RuntimeHost::where('fly_account_id', $platformAccount->id)->sole()->team_id)->toBeNull();
});

it('mirrors account changes onto its host', function () {
    $account = FlyAccount::factory()->create();

    $account->update(['name' => 'Renamed', 'region' => 'sin', 'network' => 'flycast', 'is_active' => false]);

    expect(RuntimeHost::where('fly_account_id', $account->id)->sole())
        ->name->toBe('Renamed')->region->toBe('sin')->network->toBe('flycast')->is_active->toBeFalse();
});

it('refuses to delete an account whose host still runs deployments', function () {
    $account = FlyAccount::factory()->create();
    $host = RuntimeHost::where('fly_account_id', $account->id)->sole();
    $deployment = Deployment::factory()->create(['host_id' => $host->id, 'status' => DeploymentStatus::Healthy]);

    expect(fn () => (new DeleteFlyAccount)->handle($account))->toThrow(FlyException::class, 'still in use');
    expect(FlyAccount::find($account->id))->not->toBeNull();

    $deployment->update(['status' => DeploymentStatus::Destroyed]);
    (new DeleteFlyAccount)->handle($account);

    expect(FlyAccount::find($account->id))->toBeNull()
        ->and(RuntimeHost::find($host->id))->toBeNull();
});

it('moves legacy host credentials into Fly.io accounts', function () {
    $team = Team::factory()->create();
    $legacy = RuntimeHost::factory()->create([
        'driver' => DriverType::Fly,
        'team_id' => $team->id,
        'name' => 'legacy',
        'region' => 'cdg',
        'credentials' => ['api_token' => 'FlyV1 legacy', 'org_slug' => 'acme', 'extra' => 'kept'],
    ]);
    DB::table('kontext_runtime_hosts')->where('id', $legacy->id)->update(['fly_account_id' => null]);
    $accounts = FlyAccount::count();

    (require module_path('Kontext', 'database/migrations/2026_09_30_000002_link_kontext_runtime_hosts_to_flyio_accounts.php'))->moveCredentials();

    $legacy->refresh();
    $account = $legacy->flyAccount;

    expect(FlyAccount::count())->toBe($accounts + 1)
        ->and(RuntimeHost::count())->toBe(1)
        ->and($account->api_token)->toBe('FlyV1 legacy')
        ->and($account->org_slug)->toBe('acme')
        ->and($account->isOwnedBy($team))->toBeTrue()
        ->and($legacy->credentials)->toBe(['extra' => 'kept']);
});

it('runs Fly deployments through the account client', function () {
    $account = FlyAccount::factory()->create(['api_token' => 'FlyV1 acct']);
    $host = RuntimeHost::where('fly_account_id', $account->id)->sole();

    Http::fake(['*' => Http::response(['apps' => []])]);

    expect((new CheckRuntimeHost)->handle($host))->toBeTrue();
    Http::assertSent(fn ($request) => $request->header('Authorization') === ['FlyV1 acct']);
});
