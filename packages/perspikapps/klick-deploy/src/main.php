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

// Keep only the current release on the server. (Deployer treats 0 as
// "never clean up", so there is no "keep none" value to use for unstable.)
set('keep_releases', 1);

// Define the source path for the deployment
set('source_path', './');

// Archive the already-checked-out working tree on the runner and upload a
// single tarball, instead of the default 'archive' strategy which makes the
// remote host clone/fetch a bare mirror of the repository from GitHub on
// every deploy. cPanel hosts' outbound network to GitHub is the slowest,
// least reliable leg of a deploy; local_archive removes it entirely.
// Requires deployer/deployer ^8.0 (this strategy doesn't exist in v7).
set('update_code_strategy', 'local_archive');

// Run database seeding after every migration
after('artisan:migrate', 'artisan:db:seed');

// On unstable deployments, install dev dependencies so factories and seeders work
before('deploy:vendors', function () {
    if (isUnstable()) {
        set('composer_options', '--verbose --prefer-dist --no-progress --no-interaction --optimize-autoloader --ignore-platform-reqs');
    }
});
