<?php

namespace Deployer;

use RuntimeException;

/**
 * Resolves the cPanel database/user name for the current host.
 *
 * When a per-branch preview scope is active (see cpanel_branch_scope.php),
 * the name is suffixed with the scope slug so concurrent preview deployments
 * against the same host template never share a database.
 *
 * @throws RuntimeException If required host configuration is missing, or the
 *                           resulting name exceeds cPanel's 64 character limit.
 */
function resolveCpanelDatabaseName(): string
{
    // Retrieve the remote user
    $user = currentHost()->get('remote_user');
    if (empty($user)) {
        throw new RuntimeException('No remote user found.');
    }

    // Retrieve the application name
    $name = currentHost()->getLabels()['name'] ?? '';
    if (empty($name)) {
        throw new RuntimeException('No application name found.');
    }

    // Retrieve the environment or use a default value
    $env = currentHost()->getLabels()['env'] ?? 'default';
    if (empty($env)) {
        throw new RuntimeException('No environment found.');
    }

    // Build the database name
    $db_name = $user.'_'.strtolower($name).'_'.strtolower($env);

    // Suffix with the per-branch preview scope, if any
    $scope = get('branch_scope', null);
    if (! empty($scope)) {
        $db_name .= '_'.$scope;
    }

    // cPanel/MySQL hard-limits database and user names to 64 characters; fail
    // clearly here instead of letting the UAPI call fail with a cryptic error.
    if (strlen($db_name) > 64) {
        throw new RuntimeException("Generated database name [{$db_name}] exceeds cPanel's 64 character limit. Shorten the application name, environment label, or branch name.");
    }

    return $db_name;
}

/**
 * Task to create a database and user on cPanel if they do not already exist.
 *
 * This task ensures that the database and user are created with appropriate privileges.
 * It also sets environment variables for database connection.
 */
desc('Add database if not exists');
task('cpanel:database', function () {

    $db_name = resolveCpanelDatabaseName();

    // Set environment variables for the database
    setenv('DB_CONNECTION', 'mysql');
    setenv('DB_HOST', 'localhost');
    setenv('DB_PORT', '3306');
    setenv('DB_DATABASE', $db_name);

    // Check if the database exists
    $bases = uapi('Mysql', 'list_databases', null);
    if (! in_array($db_name, array_column($bases->data, 'database'))) {
        // Create the database if it does not exist
        info('Create database <fg=bright-magenta>'.$db_name.'</>');
        uapi('Mysql', 'create_database', ['name' => $db_name]);
    } else {
        info('Database <fg=bright-magenta>'.$db_name.'</> already exists');
    }

    // Check if the user exists
    $users = uapi('Mysql', 'list_users', null);
    $password = bin2hex(random_bytes(8)); // Generate a random password

    if (! in_array($db_name, array_column($users->data, 'user'))) {
        // Create the user if it does not exist
        info('Create database user <fg=bright-magenta>'.$db_name.'</>');
        uapi('Mysql', 'create_user', ['name' => $db_name, 'password' => $password]);

        // Set environment variables for the user
        setenv('DB_USERNAME', $db_name);
        setenv('DB_PASSWORD', $password);
    } else {
        info('Database user <fg=bright-magenta>'.$db_name.'</> already exists');
    }

    // Grant all privileges to the user on the database
    uapi('Mysql', 'set_privileges_on_database', [
        'user' => $db_name,
        'database' => $db_name,
        'privileges' => 'ALL PRIVILEGES',
    ]);
})->select('type=cpanel&db=mysql');

// Ensure the task runs after the release step
after('deploy:release', 'cpanel:database');
