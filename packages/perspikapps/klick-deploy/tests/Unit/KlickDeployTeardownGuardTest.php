<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php';
    require_once __DIR__.'/../../src/tasks/deploy/deploy_branch_scope.php'; // applyBranchScopeOverrides(), invoked directly by cpanel:teardown.
    require_once __DIR__.'/../../src/tasks/cpanel.php';

    beforeEach(function () {
        $GLOBALS['__deployer_test_config'] = [
            'alias' => 'app-alpha.example.com',
            'deploy_path' => '/home/user/app_alpha',
        ];
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'unstable'];
        $GLOBALS['__deployer_test_options'] = [];
        $GLOBALS['__deployer_test_run_calls'] = [];
        $GLOBALS['__deployer_test_run_handler'] = null;
        $GLOBALS['__deployer_test_invoked'] = [];
    });

    it('refuses to run without --branch-scope', function () {
        $GLOBALS['__deployer_test_options']['branch-scope'] = '';

        expect(fn () => ($GLOBALS['__deployer_test_tasks']['cpanel:teardown'])())
            ->toThrow(RuntimeException::class, 'requires --branch-scope');
    });

    it('never issues a destructive command when --branch-scope is missing', function () {
        $GLOBALS['__deployer_test_options']['branch-scope'] = '';

        try {
            ($GLOBALS['__deployer_test_tasks']['cpanel:teardown'])();
        } catch (RuntimeException) {
            // expected - assert no remote command ran regardless
        }

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('tears down a genuinely scoped preview and delegates ownership marker cleanup', function () {
        $GLOBALS['__deployer_test_options']['branch-scope'] = 'feature/foo-bar';

        ($GLOBALS['__deployer_test_tasks']['cpanel:teardown'])();

        $rmCalls = array_values(array_filter(
            $GLOBALS['__deployer_test_run_calls'],
            fn ($c) => str_starts_with($c, 'rm ')
        ));

        // Only the deploy_path tree - marker cleanup is delegated to the
        // generic deploy:branch_scope_release task, not run directly here.
        expect($rmCalls)->toHaveCount(1);
        expect($GLOBALS['__deployer_test_invoked'])->toBe(['deploy:branch_scope_release']);
        expect($GLOBALS['__deployer_test_config']['deploy_path'])->toEndWith(\Deployer\branchScopeSlug('feature/foo-bar'));
    });
}
