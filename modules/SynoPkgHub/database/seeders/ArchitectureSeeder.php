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
        DB::table('synopkg_architectures')->upsert([
            ['code' => 'noarch', 'family' => 'all platforms', 'patterns' => 'noarch'],
            ['code' => 'apollolake', 'family' => 'x86_64', 'patterns' => 'apollolake'],
            ['code' => 'avoton', 'family' => 'x86_64', 'patterns' => 'avoton'],
            ['code' => 'braswell', 'family' => 'x86_64', 'patterns' => 'braswell'],
            ['code' => 'broadwell', 'family' => 'x86_64', 'patterns' => 'broadwell'],
            ['code' => 'broadwellnk', 'family' => 'x86_64', 'patterns' => 'broadwellnk'],
            ['code' => 'broadwellntb', 'family' => 'x86_64', 'patterns' => 'broadwellntb'],
            ['code' => 'broadwellntbap', 'family' => 'x86_64', 'patterns' => 'broadwellntbap'],
            ['code' => 'bromolow', 'family' => 'x86_64', 'patterns' => 'bromolow'],
            ['code' => 'cedarview', 'family' => 'x86_64', 'patterns' => 'cedarview'],
            ['code' => 'coffeelake', 'family' => 'x86_64', 'patterns' => 'coffeelake'],
            ['code' => 'denverton', 'family' => 'x86_64', 'patterns' => 'denverton'],
            ['code' => 'geminilake', 'family' => 'x86_64', 'patterns' => 'geminilake'],
            ['code' => 'grantley', 'family' => 'x86_64', 'patterns' => 'grantley'],
            ['code' => 'kvmx64', 'family' => 'x86_64', 'patterns' => 'kvmx64'],
            ['code' => 'purley', 'family' => 'x86_64', 'patterns' => 'purley'],
            ['code' => 'skylaked', 'family' => 'x86_64', 'patterns' => 'skylaked'],
            ['code' => 'v1000', 'family' => 'x86_64', 'patterns' => 'v1000'],
            ['code' => 'evansport', 'family' => 'i686', 'patterns' => 'evansport'],
            ['code' => 'alpine', 'family' => 'armv7', 'patterns' => 'alpine'],
            ['code' => 'alpine4k', 'family' => 'armv7', 'patterns' => 'alpine4k'],
            ['code' => '628x', 'family' => 'armv5', 'patterns' => '628x,88f628x'],
            ['code' => 'rtd1296', 'family' => 'armv8', 'patterns' => 'rtd1296'],
            ['code' => 'armada37xx', 'family' => 'armv8', 'patterns' => 'armada37xx'],
            ['code' => 'rtd1619', 'family' => 'armv8', 'patterns' => 'rtd1619'],
            ['code' => 'rtd1619b', 'family' => 'armv8', 'patterns' => 'rtd1619b'],
        ], ['code'], ['family', 'patterns']);
    }
}
