<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\SynoPkgHub\Models\Version;

class VersionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Version::create([
            'package_id' => 1,
            'version' => 1,
            'upstream_version' => '1.0.0',
            'changelog' => 'Initial release.',
            'report_url' => 'http://example.com/report',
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
        ]);

        // Add more seed data as needed
    }
}
