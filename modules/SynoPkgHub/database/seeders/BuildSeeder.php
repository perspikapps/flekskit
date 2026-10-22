<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SynoPkgHub\Enums\BuildStatus;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;

class BuildSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('synopkg_builds')->truncate();

        $build = Build::create([
            'version_id' => 1,
            'firmware_id' => 1,
            'publisher_user_id' => 1,
            'asset_id' => 'asset123', // Updated field
            'extract_size' => 1024,
            'path' => 'example/path/to/build.spk',
            'checksum' => 'abc123',
            'status' => BuildStatus::Ready->value,
            'insert_date' => now(),
            'active' => true,
        ]);

        $build->architectures()->attach([
            Architecture::findByCode('noarch'),
            Architecture::findByCode('geminilake'),
        ]);

        // Add more seed data as needed
    }
}
