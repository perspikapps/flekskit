<?php

declare(strict_types=1);

namespace Perspikapps\LaravelGithubApp\Database\Seeders;

use Illuminate\Database\Seeder;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppConfig;

/**
 * GitHub App Configuration Seeder
 *
 * @description Syncs GitHub App configurations from config files to the database.
 */
class GithubAppConfigSeeder extends Seeder
{
    /**
     * Seed the application's database with GitHub App configurations.
     *
     * This seeder reads the GitHub App configurations from the config file
     * and creates or updates the corresponding database records.
     */
    public function run(): void
    {
        $action = new SyncGithubAppConfig();
        $action->handle($this->command);
    }
}
