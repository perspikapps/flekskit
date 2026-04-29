<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\SynoPkgHub\Models\Firmware;

class FirmwareSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Firmware::updateOrCreate(
            ['build' => 72806],
            ['version' => '7.2', 'type' => 'release']
        );

        // Add more seed data as needed
    }
}
