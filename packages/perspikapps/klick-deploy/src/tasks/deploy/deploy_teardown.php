<?php

namespace Deployer;

use RuntimeException;

// -----------------------------------------------------------------------------
// @file deploy_teardown.php
// @desc Generic, host-type-agnostic master teardown task for a preview
//       deployment scope. Knows nothing about cPanel (or any other host
//       type) - it only resolves the scope, guards against destroying a
//       non-preview host, and removes the deploy_path files + ownership
//       marker. Provisioning components hook their own removal logic onto
//       this task the same way they hook their creation logic onto
//       deploy:release (see cpanel_domain.php, cpanel_database.php,
//       cpanel_mail.php's :down tasks).
// -----------------------------------------------------------------------------

desc('Remove a preview deployment scope (files + whatever provisioning tasks hook into this)');
task('deploy:teardown', function () {
    $scope = trim((string) input()->getOption('scope'));

    if ($scope === '') {
        throw new RuntimeException('deploy:teardown requires --scope=<value>. Refusing to operate on a non-preview host.');
    }

    $slug = applyScopeOverrides($scope);

    $alias = get('alias');
    $deployPath = rtrim((string) get('deploy_path'), '/');

    // Defensive guard before any destructive action: the scoped deploy_path
    // must actually be derived from this scope, never the host's base path.
    if (! str_ends_with($deployPath, '-'.$slug)) {
        throw new RuntimeException("Refusing to remove [{$deployPath}]: it does not look like a scoped preview path.");
    }

    info('Tearing down preview deployment for scope <fg=bright-magenta>'.$scope.'</> ('.$alias.')');
});

// Component :down tasks (cpanel:domain:down, cpanel:database:down,
// cpanel:mail:down, ...) hook themselves in here via after('deploy:teardown', ...),
// mirroring how their :up counterparts hook onto after('deploy:release', ...).
// Files + the ownership marker are generic (not provisioning-component
// specific), so they're handled directly by this task rather than a hook.
after('deploy:teardown', 'deploy:scope_release');

desc('Remove the deploy_path directory tree for a preview deployment scope');
task('deploy:teardown_files', function () {
    $deployPath = rtrim((string) get('deploy_path'), '/');

    info('Removing deploy path <fg=bright-magenta>'.$deployPath.'</>');
    run('rm -rf '.escapeshellarg($deployPath));
})->hidden();

after('deploy:teardown', 'deploy:teardown_files');

// Registered last (after every component :down hook and the generic
// files/marker cleanup above) purely for a clean closing log line.
task('deploy:teardown_done', function () {
    info('Preview deployment for scope <fg=bright-magenta>'.get('scope_source').'</> torn down.');
})->hidden();

after('deploy:teardown', 'deploy:teardown_done');
