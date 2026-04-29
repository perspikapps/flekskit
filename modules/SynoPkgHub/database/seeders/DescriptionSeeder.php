<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SynoPkgHub\Models\Description;

class DescriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('synopkg_descriptions')->truncate();

        Description::create([
            'version_id' => 1,
            'language_id' => 1,
            'description' => 'This is an example package description in English.',
        ]);

        Description::create([
            'version_id' => 1,
            'language_id' => 2,
            'description' => 'Ceci est une description de package exemple en français.',
        ]);

        // Add more seed data as needed
    }
}
