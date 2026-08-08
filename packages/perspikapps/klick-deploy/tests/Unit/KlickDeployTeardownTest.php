<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php';
    require_once __DIR__.'/../../src/tasks/deploy/deploy_scope.php'; // applyScopeOverrides(), invoked directly by deploy:teardown.
    require_once __DIR__.'/../../src/tasks/deploy/deploy_teardown.php';
    require_once __DIR__.'/../../src/tasks/cpanel.php'; // cpanel:domain:down / cpanel:database:down / cpanel:mail:down

    beforeEach(function () {
        $GLOBALS['__deployer_test_config'] = [
            'alias' => 'app-alpha.example.com',
            'deploy_path' => '/home/user/app_alpha',
        ];
        $GLOBALS['__deployer_test_host_labels'] = ['env' => 'unstable'];
        $GLOBALS['__deployer_test_host_config'] = ['remote_user' => 'perspika'];
        $GLOBALS['__deployer_test_options'] = [];
        $GLOBALS['__deployer_test_run_calls'] = [];
        $GLOBALS['__deployer_test_run_handler'] = null;
        $GLOBALS['__deployer_test_invoked'] = [];
    });

    // --- deploy:teardown (generic master task) ------------------------------

    it('refuses to run without --scope', function () {
        $GLOBALS['__deployer_test_options']['scope'] = '';

        expect(fn () => ($GLOBALS['__deployer_test_tasks']['deploy:teardown'])())
            ->toThrow(RuntimeException::class, 'requires --scope');
    });

    it('never resolves a scope when --scope is missing', function () {
        $GLOBALS['__deployer_test_options']['scope'] = '';

        try {
            ($GLOBALS['__deployer_test_tasks']['deploy:teardown'])();
        } catch (RuntimeException) {
            // expected
        }

        expect($GLOBALS['__deployer_test_config']['alias'])->toBe('app-alpha.example.com');
    });

    it('resolves the scoped alias/deploy_path and knows nothing about cPanel', function () {
        $GLOBALS['__deployer_test_options']['scope'] = 'feature/foo-bar';

        ($GLOBALS['__deployer_test_tasks']['deploy:teardown'])();

        $slug = \Deployer\scopeSlug('feature/foo-bar');
        expect($GLOBALS['__deployer_test_config']['deploy_path'])->toBe("/home/user/app_alpha-{$slug}");
        // The master task itself issues no remote commands - that's delegated
        // entirely to whatever hooks onto it (deploy:teardown_files, the
        // cPanel :down tasks, deploy:scope_release).
        expect($GLOBALS['__deployer_test_run_calls'])->toBe([]);
    });

    // --- deploy:teardown_files (generic file cleanup, hooked onto deploy:teardown) ---

    it('teardown_files removes the deploy_path tree', function () {
        ($GLOBALS['__deployer_test_tasks']['deploy:teardown_files'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toHaveCount(1);
        expect($GLOBALS['__deployer_test_run_calls'][0])->toBe("rm -rf '/home/user/app_alpha'");
    });

    // --- cPanel component :down tasks (each self-hooks onto deploy:teardown) ---

    it('cpanel:domain:down removes the subdomain via API 2, tolerantly', function () {
        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_contains($cmd, 'cpapi2')
            ? json_encode(['cpanelresult' => ['event' => ['result' => 1]]])
            : '';

        ($GLOBALS['__deployer_test_tasks']['cpanel:domain:down'])();

        $call = $GLOBALS['__deployer_test_run_calls'][0] ?? null;
        expect($call)->not->toBeNull();
        expect($call)->toContain('SubDomain');
        expect($call)->toContain('delsubdomain');
        expect($call)->toContain('domain=app-alpha.example.com');
    });

    it('cpanel:database:down removes the database and user, tolerantly', function () {
        $GLOBALS['__deployer_test_host_labels'] = ['name' => 'SynoPkgHub', 'env' => 'unstable'];
        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_contains($cmd, 'uapi')
            ? json_encode(['result' => ['errors' => [], 'data' => []]])
            : '';

        ($GLOBALS['__deployer_test_tasks']['cpanel:database:down'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toHaveCount(2);
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain('delete_database');
        expect($GLOBALS['__deployer_test_run_calls'][1])->toContain('delete_user');
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain('perspika_synopkghub_unstable');
    });

    it('cpanel:mail:down removes the mail account, tolerantly', function () {
        $GLOBALS['__deployer_test_run_handler'] = fn (string $cmd) => str_contains($cmd, 'uapi')
            ? json_encode(['result' => ['errors' => [], 'data' => []]])
            : '';

        ($GLOBALS['__deployer_test_tasks']['cpanel:mail:down'])();

        expect($GLOBALS['__deployer_test_run_calls'])->toHaveCount(1);
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain('delete_pop');
        expect($GLOBALS['__deployer_test_run_calls'][0])->toContain('domain=app-alpha.example.com');
    });
}
