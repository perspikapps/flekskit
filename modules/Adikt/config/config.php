<?php

return [
    'name' => 'Adikt',

    /*
    |--------------------------------------------------------------------------
    | Advertisement Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for the Adikt advertisement management module.
    |
    */

    // Default ad statuses
    'statuses' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
    ],

    // Token statuses
    'token_statuses' => [
        'active' => 'Active',
        'expired' => 'Expired',
        'revoked' => 'Revoked',
    ],

    // Default tags
    'default_tags' => [
        'travel',
        'technology',
        'entertainment',
        'sports',
        'business',
        'health',
    ],

    // Ad selection settings
    'selection' => [
        'max_candidates' => 10, // Maximum ads to consider for weighted selection
        'age_weight_factor' => 1.0, // Weight factor for newer ads
        'impression_weight_factor' => 1.0, // Weight factor for low-impression ads
    ],
];
