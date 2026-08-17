<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php'; // Real isUnstable()/getRootDomain()/getSubDomain(), driven by the stubbed currentHost().
    require_once __DIR__.'/../../src/tasks/deploy/deploy_scope.php'; // applyScopeOverrides(), used to seed scope/scope_source.
    require_once __DIR__.'/../../src/tasks/deploy/deploy_scope_guard.php';

    beforeEach(function () {
        $GLOBALS['__deployer_test_config'] = [];
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'unstable'];
        $GLOBALS['__deployer_test_run_calls'] = [];
        $GLOBALS['__deployer_test_run_handler'] = null;
    });

    it('scope_guard:up is a no-op for a non-preview deployment', function () {
        $GLOBALS['__deployer_test_config'] = []; // no scope set

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard:up'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('scope_guard:up claims an empty scope marker for a new preview', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        \Deployer\applyScopeOverrides('feature/foo-bar');

        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_contains($cmd, 'cat ') ? '' : '';

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard:up'])();

        $writeCalls = array_values(array_filter(
            $GLOBALS['__deployer_test_run_calls'],
            fn ($c) => str_starts_with($c, 'printf')
        ));
        expect($writeCalls)->toHaveCount(1);
        expect($writeCalls[0])->toContain('feature/foo-bar');
    });

    it('scope_guard:up refuses a scope already owned by a different value', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        \Deployer\applyScopeOverrides('feature/foo-bar');

        // Simulate the marker file already holding a *different* scope value.
        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_starts_with($cmd, 'cat ') ? 'some/other-branch' : '';

        expect(fn () => ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard:up'])())
            ->toThrow(RuntimeException::class, 'already owned by');
    });

    it('scope_guard:down is a no-op for a non-preview deployment', function () {
        $GLOBALS['__deployer_test_config'] = []; // no scope set

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard:down'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('scope_guard:down removes the ownership marker for a scoped deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        $slug = \Deployer\applyScopeOverrides('feature/foo-bar');

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard:down'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toHaveCount(1);
        expect($GLOBALS['__deployer_test_run_calls'][0])->toStartWith('rm -f');
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain(".preview-scope-{$slug}");
    });
}
