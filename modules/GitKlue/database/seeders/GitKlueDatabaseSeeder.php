<?php

/**
 * GitKlueDatabaseSeeder
 *
 * @description Entry point seeder for the GitKlue module.
 */

namespace Modules\GitKlue\Database\Seeders;

use Illuminate\Database\Seeder;

class GitKlueDatabaseSeeder extends Seeder
{
    /**
     * Run the module's database seeders.
     */
    public function run(): void
    {
        // GitKlue data is created by users connecting their own repositories;
        // there is nothing meaningful to seed.
    }
}
