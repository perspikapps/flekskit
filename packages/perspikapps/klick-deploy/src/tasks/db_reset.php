<?php

namespace Deployer;

/**
 * Override the built-in artisan:migrate task to perform a full database reset
 * on alpha environments. For all other environments the standard incremental
 * migrate --force is executed, preserving live data.
 */
task('artisan:migrate', function () {
    $env = currentHost()->getLabels()['env'] ?? 'production';

    if ($env === 'alpha') {
        warning('Alpha environment — performing full database reset (migrate:fresh)...');
        artisan('migrate:fresh --force')();
    } else {
        artisan('migrate --force')();
    }
})->desc('Execute artisan migrate (migrate:fresh on alpha, migrate on all other environments)');

/**
 * Force-unlock the deployment lock after a failed alpha deployment.
 * Without this, any subsequent deploy attempt is blocked by a stale lock file
 * left behind by the failed migrate:fresh / seed sequence.
 */
after('deploy:failed', function () {
    if ((currentHost()->getLabels()['env'] ?? 'production') === 'alpha') {
        warning('Alpha environment — forcing deploy:unlock to allow re-deployment...');
        invoke('deploy:unlock');
    }
});
