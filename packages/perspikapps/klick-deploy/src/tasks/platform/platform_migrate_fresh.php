<?php

namespace Deployer;

/**
 * Task to refresh the database for alpha environments.
 *
 * This task runs migrate:fresh --seed to completely refresh the database.
 * It only runs when deploying to alpha environment.
 */
desc('Refresh database for alpha environment');
task('platform:migrate:fresh', function () {
    $env = currentHost()->getLabels()['env'] ?? '';
    
    if ($env === 'alpha') {
        info('Alpha environment detected - refreshing database with migrate:fresh --seed');
        artisan('migrate:fresh --seed --force')();
    } else {
        info('Skipping database refresh - only runs in alpha environment');
    }
});

// Run after database is set up but before regular migrations
after('cpanel:database', 'platform:migrate:fresh');
