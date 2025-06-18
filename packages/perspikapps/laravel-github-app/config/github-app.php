<?php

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
        'myapp' => [
            'name' => 'My GitHub App',
            'webhook_secret' => env('GITHUB_APP_WEBHOOK_SECRET'),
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
    | the github_apps and github_installations tables.
    |
    */
    'table_names' => [
        'apps' => 'github_apps',
        'installations' => 'github_installations',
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
        'prefix' => 'github',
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
];
