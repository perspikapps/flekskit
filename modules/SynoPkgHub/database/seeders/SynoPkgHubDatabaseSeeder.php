<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Perspikapps\LaravelGithubApp\Database\Seeders\GithubAppConfigSeeder;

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
        $this->call(GithubAppConfigSeeder::class);
    }
}
