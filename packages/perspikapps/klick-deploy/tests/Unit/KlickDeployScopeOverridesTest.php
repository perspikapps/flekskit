<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php'; // Real isUnstable()/getRootDomain()/getSubDomain()/scopeOwnershipMarker(), driven by the stubbed currentHost().
    require_once __DIR__.'/../../src/tasks/deploy/deploy_scope.php';
    require_once __DIR__.'/../../src/tasks/deploy/deploy_scope_guard.php';
    require_once __DIR__.'/../../src/tasks/deploy/deploy_scope_release.php';

    beforeEach(function () {
        $GLOBALS['__deployer_test_config'] = [];
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'unstable'];
        $GLOBALS['__deployer_test_run_calls'] = [];
        $GLOBALS['__deployer_test_run_handler'] = null;
    });

    it('returns null and leaves the host untouched for a normal (non-preview) deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';

        expect(\Deployer\applyScopeOverrides(''))->toBeNull();
        expect(\Deployer\applyScopeOverrides(null))->toBeNull();
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe('app-alpha.example.com');
    });

    it('rewrites alias, deploy_path, and scope for a preview deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        $slug = \Deployer\applyScopeOverrides('feature/foo-bar');

        expect($slug)->toBe(\Deployer\scopeSlug('feature/foo-bar'));
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe("app-alpha-{$slug}.example.com");
        expect($GLOBALS['__deployer_test_config']['deploy_path'])->toBe("/home/user/app_alpha-{$slug}");
        expect($GLOBALS['__deployer_test_config']['scope'])->toBe($slug);
        expect($GLOBALS['__deployer_test_config']['scope_source'])->toBe('feature/foo-bar');
    });

    it('refuses to scope a host that is not labelled unstable', function () {
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'production'];
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        expect(fn () => \Deployer\applyScopeOverrides('feature/foo-bar'))
            ->toThrow(RuntimeException::class, 'is not unstable');

        // The host must be left exactly as configured - no partial rewrite.
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe('app-alpha.example.com');
    });

    it('refuses a non-subdomain alias', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app';

        expect(fn () => \Deployer\applyScopeOverrides('feature/foo-bar'))
            ->toThrow(RuntimeException::class, 'not configured as a subdomain');
    });

    it('refuses a resulting DNS label longer than 63 characters', function () {
        $GLOBALS['__deployer_test_config']['alias'] = str_repeat('a', 60).'.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app';

        expect(fn () => \Deployer\applyScopeOverrides('feature/foo-bar'))
            ->toThrow(RuntimeException::class, "DNS's 63-character limit");
    });

    it('is idempotent when re-applied for the same scope value', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        $first = \Deployer\applyScopeOverrides('feature/foo-bar');
        $aliasAfterFirst = $GLOBALS['__deployer_test_config']['alias'];

        $second = \Deployer\applyScopeOverrides('feature/foo-bar');

        expect($second)->toBe($first);
        expect($GLOBALS['__deployer_test_config']['alias'])->toBe($aliasAfterFirst);
    });

    it('refuses to re-apply a different scope value over an already-scoped host', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';

        \Deployer\applyScopeOverrides('feature/foo-bar');

        expect(fn () => \Deployer\applyScopeOverrides('feature/other-branch'))
            ->toThrow(RuntimeException::class, 'already been applied with slug');
    });

    it('scope_guard is a no-op for a non-preview deployment', function () {
        $GLOBALS['__deployer_test_config'] = []; // no scope set

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('scope_guard claims an empty scope marker for a new preview', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        \Deployer\applyScopeOverrides('feature/foo-bar');

        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_contains($cmd, 'cat ') ? '' : '';

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard'])();

        $writeCalls = array_values(array_filter(
            $GLOBALS['__deployer_test_run_calls'],
            fn ($c) => str_starts_with($c, 'printf')
        ));
        expect($writeCalls)->toHaveCount(1);
        expect($writeCalls[0])->toContain('feature/foo-bar');
    });

    it('scope_guard refuses a scope already owned by a different value', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        \Deployer\applyScopeOverrides('feature/foo-bar');

        // Simulate the marker file already holding a *different* scope value.
        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_starts_with($cmd, 'cat ') ? 'some/other-branch' : '';

        expect(fn () => ($GLOBALS['__deployer_test_tasks']['deploy:scope_guard'])())
            ->toThrow(RuntimeException::class, 'already owned by');
    });

    it('scope_release is a no-op for a non-preview deployment', function () {
        $GLOBALS['__deployer_test_config'] = []; // no scope set

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_release'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    it('scope_release removes the ownership marker for a scoped deployment', function () {
        $GLOBALS['__deployer_test_config']['alias'] = 'app-alpha.example.com';
        $GLOBALS['__deployer_test_config']['deploy_path'] = '/home/user/app_alpha';
        $slug = \Deployer\applyScopeOverrides('feature/foo-bar');

        ($GLOBALS['__deployer_test_tasks']['deploy:scope_release'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toHaveCount(1);
        expect($GLOBALS['__deployer_test_run_calls'][0])->toStartWith('rm -f');
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain(".preview-scope-{$slug}");
    });
}
