<?php

/**
 * GithubAppVisibilitySeeder
 *
 * @description Seeds the GithubAppVisibility table to configure which GitHub Apps
 * are visible to which tenants for the SynoPkgHub module.
 *
 * @author flekskit
 */

namespace Modules\SynoPkgHub\Database\Seeders;

use App\Models\Team;
use Illuminate\Database\Seeder;
use Log;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

class GithubAppVisibilitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * This method configures the visibility of GitHub Apps for the SynoPkgHub module.
     * It follows the Single Responsibility Principle by isolating visibility configuration logic.
     */
    public function run(): void
    {
        // Get the SynoPkgHub GitHub App
        $synoPkgHubApp = GithubApp::where('name', config('synopkghub.github-app.name', 'SynoPkgHub'))->first();

        if (! $synoPkgHubApp) {
            Log::warning('SynoPkgHub GitHub App not found. Make sure to run GithubAppSeeder first.');

            return;
        }

        Log::info('Seeding GithubAppVisibility for SynoPkgHub module');

        // Get tenant model class from config
        $tenantModel = config('github-app.tenant_model', Team::class);

        // Make the SynoPkgHub app visible to all existing tenants by default
        // In production, you might want to be more selective
        if (class_exists($tenantModel)) {
            $tenants = $tenantModel::all();

            foreach ($tenants as $tenant) {
                GithubAppVisibility::updateOrCreate(
                    [
                        'github_app_id' => $synoPkgHubApp->id,
                        'module_name' => 'SynoPkgHub',
                        'tenant_id' => $tenant->id,
                    ],
                    [
                        'is_enabled' => true,
                        'metadata' => [
                            'auto_seeded' => true,
                            'seeded_at' => now()->toISOString(),
                        ],
                    ]
                );

                Log::info("Made SynoPkgHub app visible to tenant: {$tenant->name} (ID: {$tenant->id})");
            }
        } else {
            Log::warning("Tenant model class {$tenantModel} not found. Visibility rules not created.");
        }

        // Create a default visibility rule for any new tenants (tenant_id = null means global default)
        GithubAppVisibility::updateOrCreate(
            [
                'github_app_id' => $synoPkgHubApp->id,
                'module_name' => 'SynoPkgHub',
                'tenant_id' => null, // Global default
            ],
            [
                'is_enabled' => true,
                'metadata' => [
                    'auto_seeded' => true,
                    'is_default' => true,
                    'seeded_at' => now()->toISOString(),
                ],
            ]
        );

        Log::info('Created default visibility rule for SynoPkgHub module');
    }
}
