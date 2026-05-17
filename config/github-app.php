<?php

use App\Models\Team;
use Nwidart\Modules\Module;

/**
 * Laravel GitHub App configuration
 */

return [
    /*
    |--------------------------------------------------------------------------
    | GitHub App Configuration
    |--------------------------------------------------------------------------
    || Here you can set the configuration for your GitHub App. Make sure to
    | fill in the required fields with your GitHub App details.
    |*/
    'app' => [
        'synopkghub' => [
            'name' => 'SynoPkgHub GitHub App',
            'app_id' => env('SYNOPKGHUB_APP_ID'),
            'client_id' => env('SYNOPKGHUB_CLIENT_ID'),
            'client_secret' => env('SYNOPKGHUB_CLIENT_SECRET'),
            'enabled_domain' => env('SYNOPKGHUB_ENABLED_DOMAIN'),
            'webhook_secret' => env('SYNOPKGHUB_WEBHOOK_SECRET'),
            'private_key' => env('SYNOPKGHUB_PRIVATE_KEY'),
            'permissions' => [
                'contents' => 'write',
                'issues' => 'write',
                'pull_requests' => 'write',
            ],
            'events' => [
                'push',
                'pull_request',
                'issues',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Table Names
    |--------------------------------------------------------------------------
    |
    | You can customize the table names here. By default, the package will use
    | the github_apps and github_installs tables.
    |
    */
    'table_names' => [
        'apps' => 'github_apps',
        'installs' => 'github_app_installs',
        'visibilities' => 'github_app_visibilities',
        'repositories' => 'github_repositories',
        'releases' => 'github_releases',
        'webhook_logs' => 'github_webhook_logs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Configure the route settings for the GitHub App package. You can customize
    | the prefix, middleware and more.
    |
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'github-app',
        'middleware' => ['web', 'auth'],
        'name' => 'github-app.',
    ],

    /*
    |--------------------------------------------------------------------------
    | OAuth Defaults
    |--------------------------------------------------------------------------
    |
    | Configure the default OAuth settings for GitHub authentication.
    |
    */
    'oauth' => [
        'scopes' => ['repo', 'read:user'],
        'authorize_url' => 'https://github.com/login/oauth/authorize',
        'token_url' => 'https://github.com/login/oauth/access_token',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache & Performance
    |--------------------------------------------------------------------------
    |
    | Configure the cache settings for the GitHub API responses.
    |
    */
    'cache' => [
        'enabled' => true,
        'ttl' => 3600, // 1 hour
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenant Model
    |--------------------------------------------------------------------------
    |
    | Define the tenant model class to be used for multi-tenancy. By default,
    | this uses the Team model from the User's teams (Laravel Jetstream).
    | You can override this to use a different model if needed.
    | Use null to disable multi-tenancy.
    */
    'tenant_model' => Team::class,

    /*
    |--------------------------------------------------------------------------
    | Visibility Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the visibility system for GitHub Apps. This determines which
    | apps are available to which entities (modules, teams, etc.).
    |
    */
    'visibility' => [
        'related_type' => 'module',
        'related_model' => Module::class,
        'related_key_field' => 'name', // Use module name as the key
        'table_name' => 'github_app_visibilities',
    ],
];
