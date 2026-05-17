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
    | Git Plugins
    |--------------------------------------------------------------------------
    | The git provider plugins available for repository selection.
    | Each entry is a package identifier. Currently supported:
    | - perspikapps/laravel-github-app
    */
    'git_plugins' => [
        'perspikapps/laravel-github-app',
    ],

    'github-app' => [
        'app_id' => env('SYNOPKGHUB_APP_ID'),
        'client_id' => env('SYNOPKGHUB_CLIENT_ID'),
        'client_secret' => env('SYNOPKGHUB_CLIENT_SECRET'),
        'enabled_domain' => env('SYNOPKGHUB_ENABLED_DOMAIN'),
        'webhook_secret' => env('SYNOPKGHUB_WEBHOOK_SECRET'),
        'private_key' => env('SYNOPKGHUB_PRIVATE_KEY'),
    ],
];
