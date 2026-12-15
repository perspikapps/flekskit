<?php

return [
    'name' => 'Fiskal',

    /*
    |--------------------------------------------------------------------------
    | Fiscal year presets
    |--------------------------------------------------------------------------
    |
    | Offered as one-tap presets on the country form. Keyed by ISO 3166-1
    | alpha-2 so the country form can pre-select one from the ISO code.
    |
    */
    'fiscal_year_presets' => [
        'FR' => ['label' => 'France (01/01)', 'day' => 1, 'month' => 1],
        'GB' => ['label' => 'United Kingdom (06/04)', 'day' => 6, 'month' => 4],
        'AU' => ['label' => 'Australia (01/07)', 'day' => 1, 'month' => 7],
        'US' => ['label' => 'United States (01/01)', 'day' => 1, 'month' => 1],
    ],

    /*
    |--------------------------------------------------------------------------
    | Estimation defaults
    |--------------------------------------------------------------------------
    */
    'estimation' => [
        'lookback_years' => 3,
        'decay' => 0.7,
        'k' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Colour policy
    |--------------------------------------------------------------------------
    |
    | Grey and near-grey colours are reserved for "not yet defined" days, so a
    | country colour must carry at least this much HSL saturation.
    |
    */
    'minimum_saturation' => 15,
];
