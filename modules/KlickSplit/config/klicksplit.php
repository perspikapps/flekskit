<?php

return [
    'name' => 'KlickSplit',

    /* -------------------------------------------------------------------------
    | Git engine
    |--------------------------------------------------------------------------
    | Split and merge-back run server-side in queue jobs. Each monorepo keeps a
    | bare mirror under `mirror_path`, refreshed with `git fetch` on each run.
    */
    'git_binary' => env('KLICKSPLIT_GIT_BINARY', 'git'),

    'mirror_path' => env('KLICKSPLIT_MIRROR_PATH', storage_path('app/klicksplit')),

    // Remote URL template; {repo} is the repository full name (owner/name).
    'remote_url' => env('KLICKSPLIT_REMOTE_URL', 'https://github.com/{repo}.git'),

    // Seconds allowed for a single git command.
    'timeout' => (int) env('KLICKSPLIT_TIMEOUT', 900),

    'queue' => env('KLICKSPLIT_QUEUE', 'klicksplit'),

    // Prefix of every branch KlickSplit pushes; PRs from these branches never
    // trigger a merge-back (loop prevention).
    'branch_prefix' => 'klicksplit/',

    // Commit trailer marking commits authored by KlickSplit.
    'trailer' => 'KlickSplit-Source',

    'committer' => [
        'name' => env('KLICKSPLIT_COMMITTER_NAME', 'klicksplit[bot]'),
        'email' => env('KLICKSPLIT_COMMITTER_EMAIL', 'klicksplit[bot]@users.noreply.github.com'),
    ],

    /* -------------------------------------------------------------------------
    | GitHub App Configuration
    |--------------------------------------------------------------------------
    | Injected into the github-app package config under the `klicksplit` key by
    | the KlickSplit service provider.
    */
    'github-app' => [
        'name' => 'KlickSplit GitHub App',
        'app_id' => env('KLICKSPLIT_APP_ID'),
        'client_id' => env('KLICKSPLIT_CLIENT_ID'),
        'client_secret' => env('KLICKSPLIT_CLIENT_SECRET'),
        'webhook_secret' => env('KLICKSPLIT_WEBHOOK_SECRET'),
        'private_key' => env('KLICKSPLIT_APP_KEY'),
        'permissions' => [
            'contents' => 'write',
            'pull_requests' => 'write',
            'metadata' => 'read',
        ],
        'events' => [
            'push',
            'pull_request',
        ],
    ],
];
