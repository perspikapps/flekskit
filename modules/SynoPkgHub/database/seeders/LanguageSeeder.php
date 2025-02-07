<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('synopkg_languages')->truncate();
        DB::table('synopkg_languages')->insert([
            ['code' => 'enu', 'description' => 'English'],
            ['code' => 'cht', 'description' => 'Traditional Chinese'],
            ['code' => 'chs', 'description' => 'Simplified Chinese'],
            ['code' => 'krn', 'description' => 'Korean'],
            ['code' => 'ger', 'description' => 'German'],
            ['code' => 'fre', 'description' => 'French'],
            ['code' => 'ita', 'description' => 'Italian'],
            ['code' => 'spn', 'description' => 'Spanish'],
            ['code' => 'jpn', 'description' => 'Japanese'],
            ['code' => 'dan', 'description' => 'Danish'],
            ['code' => 'nor', 'description' => 'Norwegian'],
            ['code' => 'sve', 'description' => 'Swedish'],
            ['code' => 'nld', 'description' => 'Dutch'],
            ['code' => 'rus', 'description' => 'Russian'],
            ['code' => 'plk', 'description' => 'Polish'],
            ['code' => 'ptb', 'description' => 'Brazilian Portuguese'],
            ['code' => 'ptg', 'description' => 'European Portuguese'],
            ['code' => 'hun', 'description' => 'Hungarian'],
            ['code' => 'trk', 'description' => 'Turkish'],
            ['code' => 'csy', 'description' => 'Czech'],
        ]);
    }
}
