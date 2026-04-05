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
