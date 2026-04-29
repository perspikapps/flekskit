<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SynoPkgHub\Models\Icon;

class IconSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('synopkg_icons')->truncate();

        Icon::create([
            'version_id' => 1,
            'size' => '72',
            'path' => 'example/path/to/icon_72.png',
        ]);

        Icon::create([
            'version_id' => 1,
            'size' => '120',
            'path' => 'example/path/to/icon_120.png',
        ]);

        Icon::create([
            'version_id' => 1,
            'size' => '256',
            'path' => 'example/path/to/icon_256.png',
        ]);

        // Add more seed data as needed
    }
}
