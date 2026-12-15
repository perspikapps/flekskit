<?php

/**
 * GitKlue module configuration.
 *
 * @description Central configuration for the GitKlue module: GitHub API access,
 *              Paddle billing, pricing matrix and the visual palette.
 */

return [
    'name' => 'GitKlue',

    /*
    |--------------------------------------------------------------------------
    | GitHub access
    |--------------------------------------------------------------------------
    |
    | GitKlue reads the signed-in user's repositories through the per-user OAuth
    | token stored by perspikapps/laravel-github-app in the `github_targets`
    | table. `app_id` selects which registered GitHub App the token belongs to;
    | when null, the user's most recently authorised target is used.
    |
    */
    'github' => [
        'app_id' => env('GITKLUE_GITHUB_APP_ID'),
        'api_url' => env('GITKLUE_GITHUB_API_URL', 'https://api.github.com'),
        'web_url' => env('GITKLUE_GITHUB_WEB_URL', 'https://github.com'),
        'scopes' => ['read:user', 'repo', 'workflow'],
        'fallback_scopes' => ['read:user', 'public_repo'],
        'per_page' => 100,
        'timeout' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Paddle billing
    |--------------------------------------------------------------------------
    |
    | One-time (lifetime) purchases only. Price identifiers are resolved
    | server-side from the buyer's current tier - never trusted from the client.
    |
    */
    'paddle' => [
        'api_url' => env('PADDLE_API_URL', 'https://api.paddle.com'),
        'api_key' => env('PADDLE_API_KEY'),
        'webhook_secret' => env('PADDLE_WEBHOOK_SECRET'),
        'client_token' => env('PADDLE_CLIENT_TOKEN'),
        'sandbox' => (bool) env('PADDLE_SANDBOX', false),
        'signature_tolerance' => 5, // minutes
        'prices' => [
            'extra_repo' => env('PADDLE_PRICE_EXTRA_REPO'),
            'extra_repo_hobby' => env('PADDLE_PRICE_EXTRA_REPO_HOBBY'),
            'hobby' => env('PADDLE_PRICE_HOBBY'),
            'pro' => env('PADDLE_PRICE_PRO'),
            'hobby_to_pro' => env('PADDLE_PRICE_HOBBY_TO_PRO'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pricing matrix (amounts in cents, EUR)
    |--------------------------------------------------------------------------
    */
    'pricing' => [
        'currency' => 'EUR',
        'extra_repo' => [
            'free' => 200,
            'hobby' => 100,
            'pro' => 0,
        ],
        'tiers' => [
            'hobby' => 1000,
            'pro' => 2000,
            'hobby_to_pro' => 1000,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Repository slots
    |--------------------------------------------------------------------------
    */
    'free_repo_slots' => 1,

    /*
    |--------------------------------------------------------------------------
    | Response cache (seconds)
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('GITKLUE_CACHE_ENABLED', true),
        'ttl' => env('GITKLUE_CACHE_TTL', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Graph rendering
    |--------------------------------------------------------------------------
    |
    | Lane colours cycle through the palette: three blues, then orange, then red.
    | Components reference the CSS custom properties, never these hex values.
    |
    */
    'graph' => [
        'max_commits' => 200,
        'lane_width' => 22,
        'row_height' => 56,
        'node_radius' => 7,
        'lane_tokens' => [
            '--gitklue-lane-1',
            '--gitklue-lane-2',
            '--gitklue-lane-3',
            '--gitklue-lane-4',
            '--gitklue-lane-5',
        ],
    ],
];
