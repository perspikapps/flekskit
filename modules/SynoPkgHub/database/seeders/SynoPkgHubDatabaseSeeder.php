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
        $this->call(LanguageSeeder::class);
        $this->call(ArchitectureSeeder::class);
        $this->call(FirmwareSeeder::class);
        $this->call(PackageSeeder::class);
        $this->call(VersionSeeder::class);
        $this->call(IconSeeder::class);
        $this->call(DescriptionSeeder::class);
        $this->call(DisplayNameSeeder::class);
        $this->call(BuildSeeder::class);
    }
}
