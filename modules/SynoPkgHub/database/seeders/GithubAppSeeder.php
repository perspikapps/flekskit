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
use Illuminate\Support\Facades\Log;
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
        // Vérifier que les configurations GitHub requises sont présentes
        $clientId = config('synopkghub.github-app.client_id');
        $appId = config('synopkghub.github-app.app_id');

        if (empty($clientId) || empty($appId)) {
            $this->command->warn('Skipping GithubApp seeding: GITHUB_CLIENT_ID or GITHUB_APP_ID not configured in .env');
            $this->command->info('To configure GitHub App, add the following to your .env file:');
            $this->command->info('GITHUB_APP_ID=your_app_id');
            $this->command->info('GITHUB_CLIENT_ID=your_client_id');
            $this->command->info('GITHUB_CLIENT_SECRET=your_client_secret');
            $this->command->info('GITHUB_APP_WEBHOOK_SECRET=your_webhook_secret');
            $this->command->info('GITHUB_APP_PRIVATE_KEY="your_private_key"');

            return;
        }

        // Log the app being seeded
        Log::info('Seeding GithubApp with '.config('synopkghub.github-app.name', 'SynoPkgHub'));

        GithubApp::updateOrCreate(
            ['id' => $appId],
            [
                'name' => config('synopkghub.github-app.name', 'SynoPkgHub'),
                'client_secret' => config('synopkghub.github-app.client_secret', ''),
                'client_id' => $clientId,
                'private_key' => config('synopkghub.github-app.private_key', ''),
                'webhook_secret' => config('synopkghub.github-app.webhook_secret', ''),
            ]
        );
    }
}
