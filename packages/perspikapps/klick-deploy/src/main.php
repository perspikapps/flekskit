<?php

namespace Deployer;

// Include task files for deployment
require_once __DIR__.'/tasks/helpers.php'; // Shared helper functions (isUnstable, etc.)
require_once __DIR__.'/tasks/modules.php'; // Tasks related to module management
require_once __DIR__.'/tasks/platform.php'; // Tasks related to platform configuration
require_once __DIR__.'/tasks/cpanel.php'; // Tasks related to cPanel configuration
require_once __DIR__.'/tasks/set_env.php'; // Tasks for setting environment variables
require_once __DIR__.'/tasks/set_version.php'; // Tasks for setting application version
require_once __DIR__.'/tasks/artisan.php'; // Override artisan:migrate for alpha env reset
require_once __DIR__.'/tasks/deploy.php'; // Tasks related to the deploy lifecycle

// Set the number of releases to keep on the server: none for unstable
// (preview) deployments, only 1 for production and staging.
if (function_exists('isUnstable') && isUnstable()) {
    set('keep_releases', 0);
} else {
    set('keep_releases', 1);
}

// Define the source path for the deployment
set('source_path', './');

// 'local_archive' (archive the already-checked-out runner working tree and
// upload a single tarball, skipping the remote host's GitHub clone/fetch)
// only exists in Deployer v8 — this package pins deployer/deployer ^7.0,
// where deploy:update_code only knows 'archive' and 'clone' and throws
// ConfigurationException on anything else. Stick with the default 'archive'
// strategy until a dedicated, tested upgrade to Deployer v8 lands.
set('update_code_strategy', 'archive');

// Enable SSH agent forwarding for secure connections
set('forwardAgent', 'true');

// Run database seeding after every migration
after('artisan:migrate', 'artisan:db:seed');

// On unstable deployments, install dev dependencies so factories and seeders work
before('deploy:vendors', function () {
    if (isUnstable()) {
        set('composer_options', '--verbose --prefer-dist --no-progress --no-interaction --optimize-autoloader --ignore-platform-reqs');
    }
});
