<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Module Name
    |--------------------------------------------------------------------------
    | Used by module views such as `synopkghub::index` and other
    | SynoPkgHub-specific UI integrations that read config('synopkghub.name').
    */
    'name' => 'SynoPkgHub',

    /*
    |--------------------------------------------------------------------------
    | Default Catalog Token (unstable environment only)
    |--------------------------------------------------------------------------
    | A fixed, memorable plaintext token forced onto team 1's default catalog
    | token by SynoPkgHubDatabaseSeeder when APP_ENV=unstable, so the demo
    | catalog URL stays stable across reseeds instead of changing every time.
    */
    'default_catalog_token' => env('SYNOPKGHUB_DEFAULT_CATALOG_TOKEN', 'unstable-default-catalog-token'),

    /*
    |--------------------------------------------------------------------------
    | Git Plugins
    |--------------------------------------------------------------------------
    | The git provider plugins available for repository selection.
    | Each entry is a package identifier. Currently supported:
    | - perspikapps/laravel-github-app
    */
    'git_plugins' => [
        'perspikapps/laravel-github-app',
    ],

    /* -------------------------------------------------------------------------
    | GitHub App Configuration
    |--------------------------------------------------------------------------
    | This section defines the configuration for the GitHub App integration.
    | The credentials are injected into the main github-app config by the
    | SynoPkgHub service provider, allowing the module to manage its own settings
    | without modifying the core package configuration.
    */
    'github-app' => [
        'name' => 'SynoPkgHub GitHub App',
        'app_id' => env('SYNOPKGHUB_APP_ID'),
        'client_id' => env('SYNOPKGHUB_APP_CLIENT_ID'),
        'client_secret' => env('SYNOPKGHUB_APP_CLIENT_SECRET'),
        'enabled_domain' => env('SYNOPKGHUB_APP_ENABLED_DOMAIN'),
        'webhook_secret' => env('SYNOPKGHUB_APP_WEBHOOK_SECRET'),
        'private_key' => env('SYNOPKGHUB_APP_PRIVATE_KEY'),
        // Credential fields are injected from config('synopkghub.github-app')
        // by the SynoPkgHub service provider.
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
];
