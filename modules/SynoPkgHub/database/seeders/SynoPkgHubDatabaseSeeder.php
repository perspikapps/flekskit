<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;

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
        // Seed GitHub Apps for configured domain visibility
        $this->call(GithubAppSeeder::class);
    }
}
