<?php

namespace Deployer;

/**
 * Records that this run holds the deploy lock. Host config set inside a task
 * is saved back to the master process, so deploy:failed can read it.
 */
task('deploy:lock_acquired', function () {
    set('klick_lock_acquired', true);
})->hidden();

after('deploy:lock', 'deploy:lock_acquired');

/**
 * Force-unlock the deployment lock after a failed unstable deployment.
 * Without this, any subsequent deploy attempt is blocked by a stale lock file
 * left behind by the failed migrate:fresh / seed sequence. Only a lock this
 * run acquired is released: a failure before deploy:lock (or a concurrent
 * run) must never remove another deploy's lock.
 */
task('deploy:auto_unlock', function () {
    if (isUnstable() && get('klick_lock_acquired', false)) {
        warning('Unstable environment — forcing deploy:unlock to allow re-deployment...');
        invoke('deploy:unlock');
    }
})->hidden();

after('deploy:failed', 'deploy:auto_unlock');
