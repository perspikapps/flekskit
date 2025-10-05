<?php

return [
    'name' => 'Monkey',

    // Invoice settings
    'invoice_max_amount' => env('MONKEY_INVOICE_MAX_AMOUNT', 10000),
    'invoice_rate_limit' => env('MONKEY_INVOICE_RATE_LIMIT', 50),
    'invoice_expiry_days' => env('MONKEY_INVOICE_EXPIRY_DAYS', 30),

    // Subscription settings
    'subscription_retry_delay_hours' => env('MONKEY_SUBSCRIPTION_RETRY_DELAY_HOURS', 72),

    // Monitoring rules
    'rule_evaluation_enabled' => env('MONKEY_RULE_EVALUATION_ENABLED', true),

    // Security
    'suspicious_invoice_threshold' => env('MONKEY_SUSPICIOUS_INVOICE_THRESHOLD', 100),
];
