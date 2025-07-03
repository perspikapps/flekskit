<?php

use Illuminate\Http\Request;

// Detect environment as early as possible
$earlyEnv = getenv('APP_ENV') ?: ($_SERVER['APP_ENV'] ?? ($_ENV['APP_ENV'] ?? 'production'));

/**
 * Load intl_override only in the local environment.
 * This ensures the override is not active in production or staging.
 */
if ($earlyEnv === 'local') {
    require __DIR__.'/../app/Overrides/intl_override.php';
}

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
