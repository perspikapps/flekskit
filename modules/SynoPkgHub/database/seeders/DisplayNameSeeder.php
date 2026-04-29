<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SynoPkgHub\Models\DisplayName;

class DisplayNameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('synopkg_display_names')->truncate();

        DisplayName::create([
            'version_id' => 1,
            'language_id' => 1,
            'display_name' => 'Example Package 1',
        ]);

        DisplayName::create([
            'version_id' => 1,
            'language_id' => 2,
            'display_name' => 'Exemple de package 2',
        ]);

        // Add more seed data as needed
    }
}
