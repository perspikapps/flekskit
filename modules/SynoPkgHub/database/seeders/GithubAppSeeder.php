<?php

/**
 * GithubAppSeeder
 *
 * @description Seeds the GithubApp table with initial configuration from github-app config.
 *
 * @author flekskit
 */

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class GithubAppSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * This method uses configuration values to initialize the GithubApp table.
     * It follows the Single Responsibility Principle by isolating seeding logic.
     */
    public function run(): void
    {

        // Log the app being seeded
        \Log::info('Seeding GithubApp with '.config('synopkghub.github-app.name', 'SynoPkgHub'));

        GithubApp::updateOrCreate(
            ['id' => config('synopkghub.github-app.app_id')],
            [
                'name' => config('synopkghub.github-app.name', 'SynoPkgHub'),
                'client_secret' => config('synopkghub.github-app.client_secret', ''),
                'client_id' => config('synopkghub.github-app.client_id', 1),
                'private_key' => config('synopkghub.github-app.private_key', ''),
                'webhook_secret' => config('synopkghub.github-app.webhook_secret', ''),
            ]
        );
    }
}
