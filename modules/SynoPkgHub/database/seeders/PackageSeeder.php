<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SynoPkgHub\Models\Package;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('synopkg_packages')->truncate();

        $package = Package::create([
            'name' => 'Example Package',
            'package' => 'example-package',
            'url' => 'http://example.com/package',
            'description' => 'This is an example package.',
        ]);
    }
}
