<?php

use App\Models\Team;

/**
 * Laravel GitHub App configuration
 */
return [
    /*
    |--------------------------------------------------------------------------
    | GitHub App Configuration
    |--------------------------------------------------------------------------
    | Here you can set the configuration for your GitHub App. Make sure to
    | fill in the required fields with your GitHub App details.
    |*/
    'app' => [
        'myapp' => [
            'name' => env('APP_NAME', 'My GitHub App'),
            'app_id' => env('GITHUBAPP_ID'),
            'client_id' => env('GITHUBAPP_CLIENT_ID'),
            'client_secret' => env('GITHUBAPP_CLIENT_SECRET'),
            'webhook_secret' => env('GITHUBAPP_WEBHOOK_SECRET'),
            'private_key' => env('GITHUBAPP_PRIVATE_KEY'),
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
            'visibility' => 'public', // public=all tenants see the app, private=only tenants with explicit visibility see the app,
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
        'targets' => 'github_targets',
        'installations' => 'github_installations',
        'repositories' => 'github_repositories',
        'releases' => 'github_releases',
        'webhook_logs' => 'github_webhook_logs',
        'visibility_records' => 'github_app_visibilities',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenant Relation
    |--------------------------------------------------------------------------
    |
    | The relations on the user model that return the tenants (e.g. teams)
    | the user belongs to or owns. Used when resolving GithubTarget
    | visibility per tenant.
    |
    */
    'tenant_relation' => ['teams', 'ownedTeams'],

    /*
    |--------------------------------------------------------------------------
    | Current Tenant Relation
    |--------------------------------------------------------------------------
    |
    | The relation on the user model that returns the tenant they are working
    | in. A GitHub account belongs to the tenant in which it is connected.
    |
    */
    'current_tenant_relation' => 'currentTeam',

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
    | Use null to disable multi-tenancy. A Jetstream team model counts as null
    | while Jetstream's team feature is off.
    */
    'tenant_model' => Team::class,
];
