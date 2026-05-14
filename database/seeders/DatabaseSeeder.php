<?php

/**
 * @description Seeds the application's database including modules and environment-specific seeders.
 *
 * @author FleksKit
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Nwidart\Modules\Facades\Module;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call(FirstUserSeeder::class);
        $this->call(JetstreamRoleSeeder::class);
        $this->call(ShieldSeeder::class);
        $this->call(ImpersonateSeeder::class);

        // Seed users, teams, and tasks only in local and unstable environments
        if (app()->environment('local', 'unstable')) {
            $this->command->info('Running development seeders (local/unstable environment)...');
            $this->call(UserSeeder::class);
            $this->call(TeamSeeder::class);
            $this->call(TaskSeeder::class);

            // Sync GitHub App config from the config file, then create visibility records.
            $this->command->call('github-app:setup');
            $this->command->call('github-app:setup-visibility');
        } else {
            $this->command->info('Skipping development seeders (not in local/unstable environment)');
        }

        // for each active module, call its main seeder
        foreach (Module::allEnabled() as $module) {

            $this->command->comment('Seeding module '.$module.'...');

            $seeder = 'Modules\\'.$module.'\\Database\\Seeders\\'.$module.'DatabaseSeeder';
            $this->call($seeder);
        }
    }
}
