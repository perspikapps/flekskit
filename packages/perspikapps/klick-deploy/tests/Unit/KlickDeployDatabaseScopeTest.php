<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php';

    beforeEach(function () {
        $GLOBALS['__deployer_test_config'] = [];
        $GLOBALS['__deployer_test_host_labels'] = ['name' => 'SynoPkgHub', 'env' => 'unstable'];
        $GLOBALS['__deployer_test_host_config'] = ['remote_user' => 'perspika'];
    });

    it('composes user_name_env, lowercased', function () {
        expect(\Deployer\databaseScopeSlug())->toBe('perspika_synopkghub_unstable');
    });

    it('suffixes with the branch_scope when a preview scope is active', function () {
        $GLOBALS['__deployer_test_config']['branch_scope'] = 'feature-fo-c6c1d9';

        expect(\Deployer\databaseScopeSlug())->toBe('perspika_synopkghub_unstable_feature-fo-c6c1d9');
    });

    it('throws when no remote_user is configured', function () {
        $GLOBALS['__deployer_test_host_config'] = [];

        expect(fn () => \Deployer\databaseScopeSlug())
            ->toThrow(RuntimeException::class, 'No remote user found');
    });

    it('throws when no name label is configured', function () {
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'unstable'];

        expect(fn () => \Deployer\databaseScopeSlug())
            ->toThrow(RuntimeException::class, 'No application name found');
    });

    it('throws with a clear message instead of silently truncating when over the length limit', function () {
        // 'perspika_' (9) + 60 'a's + '_unstable' (9) = 78 chars, over the 64 limit.
        $GLOBALS['__deployer_test_host_labels'] = ['name' => str_repeat('a', 60), 'env' => 'unstable'];

        expect(fn () => \Deployer\databaseScopeSlug())
            ->toThrow(RuntimeException::class, 'exceeds the maximum length of 64 characters');
    });

    it('respects a custom max length', function () {
        expect(fn () => \Deployer\databaseScopeSlug(10))
            ->toThrow(RuntimeException::class, 'exceeds the maximum length of 10 characters');
    });
}
