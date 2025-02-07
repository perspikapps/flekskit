<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SynoPkgHub\Models\Firmware;

class FirmwareSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('synopkg_firmwares')->truncate();

        Firmware::create([
            'version' => '7.2',
            'build' => 72806,
            'type' => 'release',
        ]);

        // Add more seed data as needed
    }
}
