<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use App\Models\Team;
use Illuminate\Database\Seeder;
use Modules\SynoPkgHub\Actions\GenerateCatalogToken;
use Modules\SynoPkgHub\Models\CatalogToken;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
use Perspikapps\LaravelGithubApp\Database\Seeders\GithubAppConfigSeeder;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

class SynoPkgHubDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * This method follows the Single Responsibility Principle (SOLID)
     * by separating seeding logic into its own class, which is also
     * a Laravel best practice.
     */
    public function run(): void
    {
        // Seed static reference data required in all environments
        $this->call(ArchitectureSeeder::class);
        $this->call(LanguageSeeder::class);
        $this->call(FirmwareSeeder::class);

        GithubApp::registerConfig('synopkghub');

        $this->call(GithubAppConfigSeeder::class);

        if (app()->environment('unstable')) {
            $this->seedUnstableDefaults();
        }
    }

    /**
     * Make the demo environment usable out of the box: the app just seeded
     * by GithubAppConfigSeeder is opt-in invisible by default, so team 1
     * couldn't connect a repository without this; team 1 also gets a
     * catalog token at a fixed, memorable value so the demo catalog URL
     * stays stable across reseeds instead of changing every time.
     */
    private function seedUnstableDefaults(): void
    {
        $team = Team::find(1);

        if (! $team) {
            $this->command?->warn('SynoPkgHub: team #1 not found, skipping unstable defaults.');

            return;
        }

        $app = GithubAppModel::first();

        if ($app) {
            (new SetGithubAppVisibility)->handle($app->id, $team, true);
        }

        $forcedToken = config('synopkghub.default_catalog_token');

        // Idempotent: drop any previous default token for team 1 first, since
        // token_hash is unique and a bare create() would collide on reseed.
        CatalogToken::withTrashed()
            ->where('team_id', $team->id)
            ->where('name', 'Default Token')
            ->forceDelete();

        (new GenerateCatalogToken)->handle($team->id, null, 'Default Token', $forcedToken);
    }
}
