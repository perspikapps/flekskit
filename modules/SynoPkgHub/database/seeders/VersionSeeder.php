<?php

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Models\Version;

class VersionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Version::create([
            'package_id' => 1,
            'version' => 1,
            'upstream_version' => '1.0.0',
            'changelog' => 'Initial release.',
            'report_url' => 'http://example.com/report',
            'spk_download_url' => 'http://example.com/download.spk',
            'distributor' => 'Example Distributor',
            'distributor_url' => 'http://example.com',
            'maintainer' => 'Example Maintainer',
            'maintainer_url' => 'http://example.com',
            'dependencies' => 'none',
            'conf_dependencies' => 'none',
            'conflicts' => 'none',
            'conf_conflicts' => 'none',
            'conf_privilege' => 'none',
            'conf_resource' => 'none',
            'install_wizard' => false,
            'upgrade_wizard' => false,
            'startable' => false,
            'license' => 'MIT',
            'insert_date' => now(),
            'status' => VersionStatus::Imported->value,
        ]);

        // Add more seed data as needed
    }
}
