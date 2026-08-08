<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php'; // Real isUnstable()/getRootDomain()/getSubDomain(), driven by the stubbed currentHost().
    require_once __DIR__.'/../../src/tasks/deploy/deploy_branch_scope.php';

    beforeEach(function () {
        $GLOBALS['__deployer_test_config'] = [];
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'unstable'];
        $GLOBALS['__deployer_test_run_calls'] = [];
        $GLOBALS['__deployer_test_run_handler'] = null;
    });

    it('returns null and leaves the host untouched for a normal (non-preview) deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';

        expect(\Deployer\applyBranchScopeOverrides(''))->toBeNull();
        expect(\Deployer\applyBranchScopeOverrides(null))->toBeNull();
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe('app-alpha.example.com');
    });

    it('rewrites alias, deploy_path, and branch_scope for a preview deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        $scope = \Deployer\applyBranchScopeOverrides('feature/foo-bar');

        expect($scope)->toBe(\Deployer\branchScopeSlug('feature/foo-bar'));
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe("app-alpha-{$scope}.example.com");
        expect($GLOBALS['__deployer_test_config']['deploy_path'])->toBe("/home/user/app_alpha-{$scope}");
        expect($GLOBALS['__deployer_test_config']['branch_scope'])->toBe($scope);
    });

    it('refuses to scope a host that is not labelled unstable', function () {
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'production'];
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        expect(fn () => \Deployer\applyBranchScopeOverrides('feature/foo-bar'))
            ->toThrow(RuntimeException::class, 'is not unstable');

        // The host must be left exactly as configured - no partial rewrite.
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe('app-alpha.example.com');
    });

    it('refuses a non-subdomain alias', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app';

        expect(fn () => \Deployer\applyBranchScopeOverrides('feature/foo-bar'))
            ->toThrow(RuntimeException::class, 'not configured as a subdomain');
    });

    it('refuses a resulting DNS label longer than 63 characters', function () {
        $GLOBALS['__deployer_test_config']['alias'] = str_repeat('a', 60).'.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app';

        expect(fn () => \Deployer\applyBranchScopeOverrides('feature/foo-bar'))
            ->toThrow(RuntimeException::class, "DNS's 63-character limit");
    });

    it('is idempotent when re-applied for the same branch', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        $first = \Deployer\applyBranchScopeOverrides('feature/foo-bar');
        $aliasAfterFirst = $GLOBALS['__deployer_test_config']['alias'];

        $second = \Deployer\applyBranchScopeOverrides('feature/foo-bar');

        expect($second)->toBe($first);
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe($aliasAfterFirst);
    });

    it('refuses to re-apply a different scope over an already-scoped host', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        \Deployer\applyBranchScopeOverrides('feature/foo-bar');

        expect(fn () => \Deployer\applyBranchScopeOverrides('feature/other-branch'))
            ->toThrow(RuntimeException::class, 'already been applied with scope');
    });

    it('branch_scope_guard is a no-op for a non-preview deployment', function () {
        $GLOBALS['__deployer_test_config'] = []; // no branch_scope set

        ($GLOBALS['__deployer_test_tasks']['deploy:branch_scope_guard'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('branch_scope_guard claims an empty scope marker for a new preview', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        \Deployer\applyBranchScopeOverrides('feature/foo-bar');

        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_contains($cmd, 'cat ') ? '' : '';

        ($GLOBALS['__deployer_test_tasks']['deploy:branch_scope_guard'])();

        $writeCalls = array_values(array_filter(
            $GLOBALS['__deployer_test_run_calls'],
            fn ($c) => str_starts_with($c, 'printf')
        ));
        expect($writeCalls)->toHaveCount(1);
        expect($writeCalls[0])->toContain('feature/foo-bar');
    });

    it('branch_scope_guard refuses a scope already owned by a different branch', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        \Deployer\applyBranchScopeOverrides('feature/foo-bar');

        // Simulate the marker file already holding a *different* branch name.
        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_starts_with($cmd, 'cat ') ? 'some/other-branch' : '';

        expect(fn () => ($GLOBALS['__deployer_test_tasks']['deploy:branch_scope_guard'])())
            ->toThrow(RuntimeException::class, 'already owned by branch');
    });

    it('branch_scope_release is a no-op for a non-preview deployment', function () {
        $GLOBALS['__deployer_test_config'] = []; // no branch_scope set

        ($GLOBALS['__deployer_test_tasks']['deploy:branch_scope_release'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('branch_scope_release removes the ownership marker for a scoped deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        $scope = \Deployer\applyBranchScopeOverrides('feature/foo-bar');

        ($GLOBALS['__deployer_test_tasks']['deploy:branch_scope_release'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toHaveCount(1);
        expect($GLOBALS['__deployer_test_run_calls'][0])->toStartWith('rm -f');
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain(".preview-scope-{$scope}");
    });
}
