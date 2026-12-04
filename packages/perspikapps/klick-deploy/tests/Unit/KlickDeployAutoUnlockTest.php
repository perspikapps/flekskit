<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php'; // Real isUnstable(), driven by the bootstrapped host.

    // Stand-in for the real deploy:unlock task (defined in Deployer's own
    // recipe/deploy/lock.php, not required here) so invoke('deploy:unlock')
    // in deploy_auto_unlock.php has something registered to call.
    \Deployer\task('deploy:unlock', function () {
        $GLOBALS['__deployer_test_invoked'][] = 'deploy:unlock';
    });

    require_once __DIR__.'/../../src/tasks/deploy/deploy_auto_unlock.php';

    beforeEach(function () {
        $GLOBALS['__deployer_test_invoked'] = [];
        \Deployer\set('klick_lock_acquired', true);
        \Deployer\deployerTestFetchOutput(); // drain any leftover buffered output
    });

    it('force-unlocks after a failed deploy on unstable environments', function () {
        \Deployer\deployerTestSetHostLabels(['env' => 'unstable']);

        \Deployer\invoke('deploy:auto_unlock');

        expect($GLOBALS['__deployer_test_invoked'])->toBe(['deploy:unlock']);
        expect(\Deployer\deployerTestFetchOutput())->toContain('forcing deploy:unlock');
    });

    it('leaves the lock alone when this run never acquired it', function () {
        \Deployer\deployerTestSetHostLabels(['env' => 'unstable']);
        \Deployer\set('klick_lock_acquired', false);

        \Deployer\invoke('deploy:auto_unlock');

        expect($GLOBALS['__deployer_test_invoked'])->toBe([]);
    });

    it('marks the lock as acquired once deploy:lock has run', function () {
        \Deployer\set('klick_lock_acquired', false);

        \Deployer\invoke('deploy:lock_acquired');

        expect(\Deployer\get('klick_lock_acquired'))->toBeTrue();
    });

    it('does nothing on stable environments', function () {
        \Deployer\deployerTestSetHostLabels(['env' => 'production']);

        \Deployer\invoke('deploy:auto_unlock');

        expect($GLOBALS['__deployer_test_invoked'])->toBe([]);
        // invoke() itself always logs a task start/end line, so assert the
        // absence of the warning specifically rather than empty output.
        expect(\Deployer\deployerTestFetchOutput())->not->toContain('warning');
    });
}
