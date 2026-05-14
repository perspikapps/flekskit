<?php

namespace Deployer;

/**
 * Force-unlock the deployment lock after a failed unstable deployment.
 * Without this, any subsequent deploy attempt is blocked by a stale lock file
 * left behind by the failed migrate:fresh / seed sequence.
 */
task('deploy:unlock_if_locked', function () {
    if (test('[ -f {{deploy_path}}/.dep/deploy.lock ]')) {
        warning('Detected stale deploy lock, running deploy:unlock before retry...');
        invoke('deploy:unlock');
    }
});

before('deploy:prepare', 'deploy:unlock_if_locked');

after('deploy:failed', function () {
    if (test('[ -f {{deploy_path}}/.dep/deploy.lock ]')) {
        warning('Deployment failed with an active lock — forcing deploy:unlock...');
        invoke('deploy:unlock');
    }
});
