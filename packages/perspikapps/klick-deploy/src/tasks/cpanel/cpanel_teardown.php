<?php

namespace Deployer;

use RuntimeException;

/**
 * Calls a cPanel UAPI function and turns any error into a warning instead of
 * throwing. Teardown must be idempotent: the PR may never have been deployed,
 * or may have already been torn down, so "the resource doesn't exist" is an
 * expected outcome, not a failure.
 */
function uapiTolerant(string $module, string $function, ?array $args, string $successMessage, string $failureMessage): void
{
    try {
        uapi($module, $function, $args);
        info($successMessage);
    } catch (RuntimeException $e) {
        warning($failureMessage.': '.$e->getMessage());
    }
}

/**
 * Removes a per-branch preview deployment: subdomain, database, database
 * user, mail account, and the deploy_path directory tree.
 *
 * Requires --branch-scope so it can never be pointed at a non-preview host —
 * without a scope there is nothing to derive, and the task refuses to run.
 */
desc('Remove a per-branch cPanel preview deployment (subdomain, database, mail, files)');
task('cpanel:teardown', function () {

    $branchScope = trim((string) input()->getOption('branch-scope'));

    if ($branchScope === '') {
        throw new RuntimeException('cpanel:teardown requires --branch-scope=<branch-name>. Refusing to operate on a non-preview host.');
    }

    $scope = applyBranchScopeOverrides($branchScope);

    $alias = get('alias');
    $deployPath = rtrim((string) get('deploy_path'), '/');

    // Defensive guard before any destructive action: the scoped deploy_path
    // must actually be derived from this scope, never the host's base path.
    if (! str_ends_with($deployPath, '-'.$scope)) {
        throw new RuntimeException("Refusing to remove [{$deployPath}]: it does not look like a scoped preview path.");
    }

    info('Tearing down preview deployment for branch <fg=bright-magenta>'.$branchScope.'</> ('.$alias.')');

    // Remove the subdomain
    uapiTolerant(
        'SubDomain',
        'delsubdomain',
        ['domain' => $alias],
        'Removed subdomain <fg=bright-magenta>'.$alias.'</>',
        'Could not remove subdomain <fg=bright-magenta>'.$alias.'</>'
    );

    // Remove the database and its user (mysql-labelled hosts only)
    if ((currentHost()->getLabels()['db'] ?? null) === 'mysql') {
        $db_name = resolveCpanelDatabaseName();

        uapiTolerant(
            'Mysql',
            'delete_database',
            ['name' => $db_name],
            'Removed database <fg=bright-magenta>'.$db_name.'</>',
            'Could not remove database <fg=bright-magenta>'.$db_name.'</>'
        );

        uapiTolerant(
            'Mysql',
            'delete_user',
            ['name' => $db_name],
            'Removed database user <fg=bright-magenta>'.$db_name.'</>',
            'Could not remove database user <fg=bright-magenta>'.$db_name.'</>'
        );
    }

    // Remove the mailer account (smtp-labelled hosts only)
    if ((currentHost()->getLabels()['mail'] ?? null) === 'smtp') {
        $mailerEmail = 'no-reply@'.$alias;

        uapiTolerant(
            'Email',
            'delete_pop',
            ['email' => 'no-reply', 'domain' => $alias],
            'Removed mail account <fg=bright-magenta>'.$mailerEmail.'</>',
            'Could not remove mail account <fg=bright-magenta>'.$mailerEmail.'</>'
        );
    }

    // Remove the deployment files
    info('Removing deploy path <fg=bright-magenta>'.$deployPath.'</>');
    run('rm -rf '.escapeshellarg($deployPath));

    info('Preview deployment for branch <fg=bright-magenta>'.$branchScope.'</> torn down.');
})->select('type=cpanel');
