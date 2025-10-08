<?php

return [
    'name' => 'Katalog',
    
    /*
    |--------------------------------------------------------------------------
    | NPV Discount Rate
    |--------------------------------------------------------------------------
    |
    | The annual discount rate used for Net Present Value calculations.
    | Default is 10% (0.10). This affects how much weight recent ratings
    | and completions have compared to older ones.
    |
    */
    'npv_discount_rate' => env('KATALOG_NPV_DISCOUNT_RATE', 0.10),
    
    /*
    |--------------------------------------------------------------------------
    | Convergence Thresholds
    |--------------------------------------------------------------------------
    |
    | Thresholds for determining high-convergence tasks
    |
    */
    'high_convergence_threshold' => 10,
    
    /*
    |--------------------------------------------------------------------------
    | Confidence Thresholds
    |--------------------------------------------------------------------------
    |
    | Sample size thresholds for data confidence levels
    |
    */
    'confidence' => [
        'high_sample_size' => 50,
        'medium_sample_size' => 10,
        'minimum_sample_size' => 5,
        'high_recency_months' => 6,
        'medium_recency_months' => 12,
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | Default items per page for catalogue listings
    |
    */
    'items_per_page' => 24,
];
