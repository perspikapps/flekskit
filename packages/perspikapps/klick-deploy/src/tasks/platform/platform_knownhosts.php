<?php

namespace Deployer;

/**
 * Adds each selected host's SSH key to the local known_hosts if missing.
 */
desc('Ensure known hosts are set');
task('platform:knownhosts', function () {
    info('Setting known hosts for <fg=magenta>{{hostname}}</>...');
    runLocally('ssh-keygen -F {{hostname}} || ssh-keyscan -H {{hostname}} >> ~/.ssh/known_hosts');
})->oncePerNode();
