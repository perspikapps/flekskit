<?php

return [
    'name' => 'Kontext',

    /*
    |--------------------------------------------------------------------------
    | MCP protocol
    |--------------------------------------------------------------------------
    | Protocol revisions the gateway accepts. The first entry is the one
    | negotiated when a client asks for a revision we do not support.
    */
    'protocol_versions' => ['2025-06-18', '2025-03-26'],

    'server_info' => [
        'name' => env('KONTEXT_SERVER_NAME', 'kontext'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Gateway limits
    |--------------------------------------------------------------------------
    */
    'rate_limit_per_minute' => (int) env('KONTEXT_RATE_LIMIT', 120),

    'http_tools' => [
        'timeout' => (int) env('KONTEXT_HTTP_TOOL_TIMEOUT', 15),
        'max_response_bytes' => (int) env('KONTEXT_HTTP_TOOL_MAX_BYTES', 1_000_000),
        // Allow HTTP tools to reach private / loopback addresses (SSRF guard off).
        'allow_private_network' => (bool) env('KONTEXT_ALLOW_PRIVATE_NETWORK', false),
    ],

    'log_retention_days' => (int) env('KONTEXT_LOG_RETENTION_DAYS', 35),

    /*
    |--------------------------------------------------------------------------
    | OAuth 2.1 authorization server
    |--------------------------------------------------------------------------
    */
    'oauth' => [
        'code_ttl' => 600,
        'access_token_ttl' => 3600,
        'refresh_token_ttl' => 60 * 60 * 24 * 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Container runtime
    |--------------------------------------------------------------------------
    */
    'runtime' => [
        // docker | fly | fake
        'default_driver' => env('KONTEXT_RUNTIME_DRIVER', 'docker'),

        'queue' => env('KONTEXT_RUNTIME_QUEUE', 'default'),

        'docker_api_version' => 'v1.45',

        'docker_network' => env('KONTEXT_DOCKER_NETWORK', 'kontext'),

        'container_port' => 8080,

        'sizes' => [
            'small' => ['cpus' => 0.25, 'memory_mb' => 256],
            'medium' => ['cpus' => 0.5, 'memory_mb' => 512],
            'large' => ['cpus' => 1, 'memory_mb' => 1024],
        ],

        'images' => [
            'node' => env('KONTEXT_RUNTIME_NODE_IMAGE', 'ghcr.io/perspikapps/kontext-runtime-node:latest'),
            'python' => env('KONTEXT_RUNTIME_PYTHON_IMAGE', 'ghcr.io/perspikapps/kontext-runtime-python:latest'),
        ],

        // Registry that built images are pushed to (required for Fly and remote Docker hosts).
        'registry' => [
            'url' => env('KONTEXT_REGISTRY_URL'),
            'username' => env('KONTEXT_REGISTRY_USERNAME'),
            'password' => env('KONTEXT_REGISTRY_PASSWORD'),
        ],

        'health_check' => [
            'attempts' => (int) env('KONTEXT_HEALTH_ATTEMPTS', 10),
            'sleep_ms' => (int) env('KONTEXT_HEALTH_SLEEP_MS', 1500),
        ],

        'proxy_timeout' => (int) env('KONTEXT_PROXY_TIMEOUT', 60),

        'max_restarts' => 3,

        // Let teams without their own runtime host (bring-your-own Fly.io
        // account) deploy on platform hosts.
        'allow_platform_hosts' => (bool) env('KONTEXT_ALLOW_PLATFORM_HOSTS', true),

        'fly' => [
            // One-shot BuildKit machine used to build GitHub sources on Fly.
            'builder_image' => env('KONTEXT_FLY_BUILDER_IMAGE', 'moby/buildkit:v0.16.0'),
            'builder_guest' => ['cpu_kind' => 'performance', 'cpus' => 2, 'memory_mb' => 4096],
            'build_timeout' => (int) env('KONTEXT_FLY_BUILD_TIMEOUT', 1200),
            // Fly proxy per-machine request concurrency.
            'concurrency' => ['soft_limit' => 50, 'hard_limit' => 100],
        ],
    ],
];
