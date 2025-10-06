<?php

namespace Deployer;

/**
 * Task to refresh the database for PR deployments to unstable environment.
 *
 * This task runs migrate:fresh --seed to completely refresh the database.
 * It only runs when deploying a pull request (app-version starts with 'pr-').
 */
desc('Refresh database for pull request deployments');
task('platform:migrate:fresh', function () {
    $appVersion = get('app-version', '');
    
    // Check if this is a PR deployment (version starts with 'pr-')
    if (strpos($appVersion, 'pr-') === 0) {
        info('Pull request deployment detected - refreshing database with migrate:fresh --seed');
        artisan('migrate:fresh --seed --force')();
    } else {
        info('Skipping database refresh - only runs for pull request deployments');
    }
});

// Run after database is set up but before regular migrations
after('cpanel:database', 'platform:migrate:fresh');
