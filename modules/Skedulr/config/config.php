<?php

return [
    'name' => 'Skedulr',

    /*
    |--------------------------------------------------------------------------
    | Calendar Synchronization Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for external calendar synchronization
    |
    */
    'calendar_sync' => [
        'default_frequency' => env('SKEDULR_SYNC_FREQUENCY', 'hourly'),
        'max_concurrent_syncs' => env('SKEDULR_MAX_CONCURRENT_SYNCS', 5),
        'timeout_seconds' => env('SKEDULR_SYNC_TIMEOUT', 30),
        'retry_failed_after_hours' => env('SKEDULR_RETRY_AFTER_HOURS', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Invitation Processing
    |--------------------------------------------------------------------------
    |
    | Configuration for automated calendar invitation processing
    |
    */
    'email_invitations' => [
        'enabled' => env('SKEDULR_INVITATIONS_ENABLED', false),
        'email_address' => env('SKEDULR_INVITATION_EMAIL', ''),

        // IMAP/POP3 settings
        'imap_host' => env('SKEDULR_IMAP_HOST', ''),
        'imap_port' => env('SKEDULR_IMAP_PORT', 993),
        'imap_encryption' => env('SKEDULR_IMAP_ENCRYPTION', 'ssl'),
        'imap_username' => env('SKEDULR_IMAP_USERNAME', ''),
        'imap_password' => env('SKEDULR_IMAP_PASSWORD', ''),
        'imap_mailbox' => env('SKEDULR_IMAP_MAILBOX', 'INBOX'),
        'search' => env('SKEDULR_IMAP_SEARCH', 'UNSEEN'),

        // Processing settings
        'auto_accept' => env('SKEDULR_AUTO_ACCEPT', true),
        'auto_decline' => env('SKEDULR_AUTO_DECLINE', true),
        'send_responses' => env('SKEDULR_SEND_RESPONSES', true),
        'check_interval_seconds' => env('SKEDULR_CHECK_INTERVAL', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Conflict Detection
    |--------------------------------------------------------------------------
    |
    | Configuration for scheduling conflict detection
    |
    */
    'conflict_detection' => [
        'enabled' => env('SKEDULR_CONFLICT_DETECTION', true),
        'buffer_minutes' => env('SKEDULR_CONFLICT_BUFFER', 0), // Buffer time between events
        'check_external_calendars' => env('SKEDULR_CHECK_EXTERNAL', true),
        'check_tasks' => env('SKEDULR_CHECK_TASKS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Critical Path Analysis
    |--------------------------------------------------------------------------
    |
    | Configuration for critical path calculation
    |
    */
    'critical_path' => [
        'max_iterations' => env('SKEDULR_MAX_ITERATIONS', 1000),
        'default_task_duration' => env('SKEDULR_DEFAULT_DURATION', 60), // minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for performance optimization
    |
    */
    'performance' => [
        'cache_critical_path' => env('SKEDULR_CACHE_CRITICAL_PATH', true),
        'cache_ttl_minutes' => env('SKEDULR_CACHE_TTL', 60),
        'max_calendar_events' => env('SKEDULR_MAX_EVENTS', 10000),
    ],
];
