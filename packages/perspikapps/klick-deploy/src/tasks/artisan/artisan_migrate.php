<?php

namespace Deployer;

/**
 * Override the built-in artisan:migrate task to perform a full database reset
 * on unstable environments. For all other environments the standard incremental
 * migrate --force is executed, preserving live data.
 */
task('artisan:migrate', function () {
    if (isUnstable()) {
        warning('Unstable environment — performing full database reset (migrate:fresh)...');
        artisan('migrate:fresh --force')();
    } else {
        artisan('migrate --force')();
    }
})->desc('Execute artisan migrate (migrate:fresh on unstable, migrate on all other environments)');

/**
 * Seed only unstable environments, right after their migrate:fresh. Stable
 * hosts keep their data: re-running seeders on every production deploy would
 * require every seeder to stay idempotent forever.
 */
task('artisan:seed_unstable', function () {
    if (isUnstable()) {
        invoke('artisan:db:seed');
    }
})->hidden();

after('artisan:migrate', 'artisan:seed_unstable');
