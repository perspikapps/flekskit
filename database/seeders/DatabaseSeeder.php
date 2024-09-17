<?php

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

        // for each active module, call its main seeder
        foreach (Module::allEnabled() as $module) {

            $this->command->comment('Seeding module '.$module.'...');

            $seeder = 'Modules\\'.$module.'\\Database\\Seeders\\'.$module.'DatabaseSeeder';
            $this->call($seeder);
        }
    }
}
