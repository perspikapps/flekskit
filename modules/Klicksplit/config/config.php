<?php

return [
    // The Klicksplit GitHub App. The key is the PEM text (or its base64) the app was created with.
    'app_id' => env('KLICKSPLIT_APP_ID'),
    'private_key' => env('KLICKSPLIT_APP_KEY'),

    // GitHub Actions OIDC trust.
    'oidc' => [
        'issuer' => 'https://token.actions.githubusercontent.com',
        'jwks_url' => 'https://token.actions.githubusercontent.com/.well-known/jwks',
        // Callers must request this audience (`id-token` audience input of the action).
        'audience' => env('KLICKSPLIT_OIDC_AUDIENCE', 'klicksplit'),
    ],

    // Repository owners whose workflows may ask for a token (comma separated).
    'allowed_callers' => array_filter(explode(',', (string) env('KLICKSPLIT_ALLOWED_CALLERS', 'tomgrv,perspikapps'))),

    // Owners a token may be minted for (comma separated).
    'allowed_targets' => array_filter(explode(',', (string) env('KLICKSPLIT_ALLOWED_TARGETS', 'tomgrv,perspikapps'))),

    'github_api' => 'https://api.github.com',
];
