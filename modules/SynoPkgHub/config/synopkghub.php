<?php

return [
    'github-app' => [
        'name' => env('GITHUB_APP_NAME', 'SynoPkgHub'),
        'enabled_domain' => env('GITHUB_APP_ENABLED_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        'app_id' => env('GITHUB_APP_ID'),
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'webhook_secret' => env('GITHUB_APP_WEBHOOK_SECRET'),
        'private_key' => env('GITHUB_APP_PRIVATE_KEY'),
    ],
];
