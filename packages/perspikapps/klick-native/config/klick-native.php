<?php

use Perspikapps\KlickNative\Capabilities\Drivers;

return [

    /*
    |--------------------------------------------------------------------------
    | Remote API (mobile surface → server)
    |--------------------------------------------------------------------------
    |
    | The device is a thin client of the FleksKit server. `base_url` is baked
    | into the bundle at build time. `pins` are base64 SHA-256 SPKI hashes of
    | intermediate CAs (keep at least two). Below `min_app_version` the server
    | answers 426 with the store URL of the platform.
    |
    */

    'api' => [
        'base_url' => env('KLICK_NATIVE_API_URL'),
        'version' => 'v1',
        'timeout' => 10,
        'connect_timeout' => 5,
        'pins' => array_values(array_filter(explode(',', (string) env('KLICK_NATIVE_API_PINS', '')))),
        'min_app_version' => env('KLICK_NATIVE_MIN_APP_VERSION', '1.0.0'),
        'store_urls' => [
            'ios' => env('KLICK_NATIVE_IOS_URL'),
            'android' => env('KLICK_NATIVE_ANDROID_URL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Languages of the app screens (picked from the phone's Accept-Language)
    |--------------------------------------------------------------------------
    */

    'locales' => ['en', 'fr'],

    /*
    |--------------------------------------------------------------------------
    | Device authentication
    |--------------------------------------------------------------------------
    */

    'auth' => [
        'access_ttl_minutes' => (int) env('KLICK_NATIVE_ACCESS_TTL', 1440),
        'refresh_ttl_days' => (int) env('KLICK_NATIVE_REFRESH_TTL', 90),
        'signature_tolerance_seconds' => 300,
        'nonce_ttl_seconds' => 600,
        'unlock_idle_seconds' => 300,
        'pin_min_length' => 6,
        'pin_max_attempts' => 5,
        'two_factor_challenge_ttl_seconds' => 300,
    ],

    /*
    |--------------------------------------------------------------------------
    | Enrollment codes (QR pairing without an email account)
    |--------------------------------------------------------------------------
    */

    'enrollment' => [
        'ttl_hours' => 24,
        'length' => 10,
        'scheme' => env('KLICK_NATIVE_SCHEME', 'flekskit'),
        'deep_link' => '{scheme}://app/klick-native/enroll?c={code}',
    ],

    /*
    |--------------------------------------------------------------------------
    | Device capabilities
    |--------------------------------------------------------------------------
    |
    | Each capability lists candidate drivers in priority order. "auto" picks
    | the first candidate whose isSupported() is true; a driver name pins one.
    | NativePHP drivers are only supported inside the native runtime, browser
    | drivers on the mobile surface outside it, fakes everywhere.
    |
    */

    'capabilities' => [
        'location' => [
            'driver' => env('KLICK_NATIVE_LOCATION_DRIVER', 'auto'),
            'candidates' => [Drivers\NativeLocationProvider::class, Drivers\BrowserLocationProvider::class, Drivers\FakeLocationProvider::class],
        ],
        'secure_store' => [
            'driver' => env('KLICK_NATIVE_SECURE_STORE_DRIVER', 'auto'),
            'candidates' => [Drivers\NativeSecureStore::class, Drivers\EncryptedFileSecureStore::class, Drivers\ArraySecureStore::class],
        ],
        'biometrics' => [
            'driver' => env('KLICK_NATIVE_BIOMETRICS_DRIVER', 'auto'),
            'candidates' => [Drivers\NativeBiometrics::class, Drivers\NullBiometrics::class],
        ],
        'push' => [
            'driver' => env('KLICK_NATIVE_PUSH_DRIVER', 'auto'),
            'candidates' => [Drivers\NativePushTokenProvider::class, Drivers\NullPushTokenProvider::class],
        ],
        'connectivity' => [
            'driver' => env('KLICK_NATIVE_CONNECTIVITY_DRIVER', 'auto'),
            'candidates' => [Drivers\NativeConnectivity::class, Drivers\HttpProbeConnectivity::class],
        ],
        'device_info' => [
            'driver' => env('KLICK_NATIVE_DEVICE_INFO_DRIVER', 'auto'),
            'candidates' => [Drivers\NativeDeviceInfoProvider::class, Drivers\BrowserDeviceInfoProvider::class],
        ],
        'integrity' => [
            'driver' => 'auto',
            'candidates' => [Drivers\NullDeviceIntegrity::class],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Offline outbox (device side)
    |--------------------------------------------------------------------------
    */

    'outbox' => [
        'flush_batch' => 20,
        'backoff_base_seconds' => 5,
        'backoff_max_seconds' => 900,
        'jitter' => 0.2,
        'sending_timeout_seconds' => 60,
        'max_attempts' => 50,
        'sent_retention_hours' => 24,
        'max_items' => 20000,
        'max_bytes' => 50_000_000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Bundle pipeline (klick-native:prepare / klick-native:build)
    |--------------------------------------------------------------------------
    */

    'bundle' => [
        'staging_path' => storage_path('klick-native/build'),
        'env_allowlist' => ['APP_NAME', 'APP_LOCALE', 'APP_FALLBACK_LOCALE', 'PUSHER_APP_KEY', 'PUSHER_APP_CLUSTER', 'PUSHER_HOST', 'PUSHER_PORT', 'PUSHER_SCHEME'],
        'env_deny_patterns' => ['*SECRET*', '*PASSWORD*', '*PRIVATE*', '*TOKEN*', 'DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_URL', 'MAIL_*', 'AWS_*', 'GITHUB_*', 'SYNOPKGHUB_*', 'REDIS_*'],
        'always_exclude' => [
            '.env', '.env.*', 'auth.json', 'storage/*.key', '*.pem',
            '.agents', '.claude', '.gemini', '.github', '.devcontainer', '.git', 'docs', 'operations', 'tests', 'node_modules',
            'deploy.yml', 'inventory.yaml', 'storage/app/private', 'phpunit.xml', 'phpmd.xml', 'phpmd.ruleset.xml', 'phpstan.neon',
            'app/Filament', 'app/Providers/Filament', 'resources/views/filament', 'database/seeders', 'database/factories',
            'storage/logs', 'storage/klick-native', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/testing',
        ],
        // Packages stripped from the staged copy. Keep empty unless the package is
        // neither required by composer.json nor auto-discovered (see docs/SECURITY.md).
        'exclude_packages' => [],
        'module_excludes' => ['app/Filament', 'routes/api.php', 'routes/web.php', 'routes/channels.php', 'tests', 'database/seeders', 'database/factories'],
    ],

    /*
    |--------------------------------------------------------------------------
    | NativePHP CLI commands used by klick-native:build
    |--------------------------------------------------------------------------
    */

    'build' => [
        'commands' => [
            'install' => 'native:install',
            'run' => 'native:run',
            'package' => 'native:package',
        ],
    ],

];
