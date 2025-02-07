<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ArchitectureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('synopkg_architectures')->truncate();
        DB::table('synopkg_architectures')->insert([
            ['code' => 'noarch', 'family' => 'all platforms'],
            ['code' => 'apollolake', 'family' => 'x86_64'],
            ['code' => 'avoton', 'family' => 'x86_64'],
            ['code' => 'braswell', 'family' => 'x86_64'],
            ['code' => 'broadwell', 'family' => 'x86_64'],
            ['code' => 'broadwellnk', 'family' => 'x86_64'],
            ['code' => 'broadwellntb', 'family' => 'x86_64'],
            ['code' => 'broadwellntbap', 'family' => 'x86_64'],
            ['code' => 'bromolow', 'family' => 'x86_64'],
            ['code' => 'cedarview', 'family' => 'x86_64'],
            ['code' => 'coffeelake', 'family' => 'x86_64'],
            ['code' => 'denverton', 'family' => 'x86_64'],
            ['code' => 'geminilake', 'family' => 'x86_64'],
            ['code' => 'grantley', 'family' => 'x86_64'],
            ['code' => 'kvmx64', 'family' => 'x86_64'],
            ['code' => 'purley', 'family' => 'x86_64'],
            ['code' => 'skylaked', 'family' => 'x86_64'],
            ['code' => 'v1000', 'family' => 'x86_64'],
            ['code' => 'evansport', 'family' => 'i686'],
            ['code' => 'alpine', 'family' => 'armv7'],
            ['code' => 'alpine4k', 'family' => 'armv7'],
            ['code' => '628x', 'family' => 'armv5'],
            ['code' => 'rtd1296', 'family' => 'armv8'],
            ['code' => 'armada37xx', 'family' => 'armv8'],
            ['code' => 'rtd1619', 'family' => 'armv8'],
            ['code' => 'rtd1619b', 'family' => 'armv8'],
        ]);
    }
}
