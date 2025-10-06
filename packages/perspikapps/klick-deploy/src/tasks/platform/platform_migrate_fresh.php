<?php

namespace Deployer;

use Symfony\Component\Console\Input\InputOption;

// Define an option to specify the application version during deployment
option('app-version', null, InputOption::VALUE_REQUIRED, 'App version being deployed');

/**
 * Task to refresh the database for unstable deployments.
 *
 * This task runs migrate:fresh --seed to completely refresh the database.
 * It only runs when deploying an unstable version (semver with prerelease tag).
 */
desc('Refresh database for unstable deployments');
task('platform:migratefresh', function () {
    // Determine the application version
    if (input()->hasOption('app-version') && ! empty(input()->getOption('app-version'))) {
        $version = input()->getOption('app-version');
    } elseif (getenv('APP_VERSION') !== false) {
        $version = getenv('APP_VERSION');
    } else {
        // If no version is provided, skip database refresh
        info('No version provided - skipping database refresh');
        return;
    }
    
    // Check if this is an unstable deployment (version contains a hyphen, indicating prerelease)
    // Examples: 1.0.0-alpha.1, 1.0.0-beta.2, 1.0.0-unstable.3, 1.0.0-pr.123
    if (strpos($version, '-') !== false) {
        info('Unstable version detected ('.$version.') - refreshing database with migrate:fresh --seed');
        artisan('migrate:fresh --seed --force')();
    } else {
        info('Stable version detected ('.$version.') - skipping database refresh');
    }
});

// Run after database is set up but before regular migrations
after('cpanel:database', 'platform:migratefresh');
