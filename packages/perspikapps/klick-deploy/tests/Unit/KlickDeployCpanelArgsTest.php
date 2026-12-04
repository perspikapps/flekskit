<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php';
    require_once __DIR__.'/../../src/tasks/cpanel.php';

    it('returns an empty argument list for no arguments', function () {
        expect(\Deployer\cpanelCliArgs(null))->toBe('');
        expect(\Deployer\cpanelCliArgs([]))->toBe('');
    });

    it('keeps a value with a space as a single URI-encoded argument', function () {
        expect(\Deployer\cpanelCliArgs(['user' => 'u_db', 'privileges' => 'ALL PRIVILEGES']))
            ->toBe('user=u_db privileges=ALL%20PRIVILEGES');
    });

    it('neutralises shell metacharacters in values', function () {
        expect(\Deployer\cpanelCliArgs(['dir' => '/home/x/app; rm -rf ~', 'quota' => 0]))
            ->toBe('dir=%2Fhome%2Fx%2Fapp%3B%20rm%20-rf%20~ quota=0');
    });
}
