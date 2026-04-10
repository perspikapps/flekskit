<?php

namespace Deployer;

/**
 * Helper function to ensure an environment variable exists in the .env file.
 *
 * This function checks if the specified environment variable key exists in the .env file.
 * If it does not exist, it appends the key with an empty value to the file.
 *
 * @param  string  $key  The environment variable key.
 */
function touch($key)
{
    run("grep -c '^$key=' {{deploy_path}}/shared/.env || echo '$key=' >>  {{deploy_path}}/shared/.env");
}

/**
 * Helper function to set or update an environment variable in the .env file.
 *
 * This function checks if the specified environment variable key exists in the .env file.
 * If it exists, it updates the value of the key. If it does not exist, it appends the key with the specified value to the file.
 *
 * @param  string  $key  The environment variable key.
 * @param  string|null  $value  The value to set for the environment variable.
 */
function setenv($key, $value = null)
{
    // If value contains spaces and is not already quoted, add double quotes
    if (strpos($value, ' ') !== false && ! (str_starts_with($value, '"') && str_ends_with($value, '"'))) {
        $value = '"'.str_replace('"', '\"', $value).'"';
    }
    run("grep -q '^$key=' {{deploy_path}}/shared/.env && sed -i -e '/^$key=/ s|=.*$|=$value|' {{deploy_path}}/shared/.env || echo '$key=$value' >> {{deploy_path}}/shared/.env");
}

/**
 * Task to set environment variables on the remote server.
 *
 * This task iterates over the labels of the current host and updates the environment variables accordingly.
 * It ensures that essential environment variables such as APP_KEY and APP_URL are set.
 */
desc('Apply remote env variables');
task('deploy:set_env', function () {
    // Iterate over the labels of the current host and set environment variables
    foreach (currentHost()->getLabels() as $label => $value) {
        // Sanitize label: add prefix, put uppercase, only alpha and underscore
        $key = 'APP_'.strtoupper(preg_replace('/[^a-z0-9A-Z_]/', '', $label));

        // Sanitize value: remove newlines and trim whitespace. If spaces are present, put the value in quotes
        $value = trim(preg_replace('/\s+/', ' ', $value));
        if (strpos($value, ' ') !== false) {
            $value = '"'.str_replace('"', '\"', $value).'"';
        }

        info('Apply <fg=bright-magenta>'.$key.'='.$value.'</>');
        setenv($key, $value);
    }

    // Ensure APP_KEY is set, generate a new one if not
    info('Ensure <fg=magenta>APP_KEY</> is set');
    touch('APP_KEY');

    // Ensure APP_URL is set, default to the current host alias
    info('Ensure <fg=magenta>APP_URL</> is set');
    setenv('APP_URL', '{{alias}}');

    // Define APP_DEBUG based on the environment
    writeln('');
    $env = currentHost()->getLabels()['env'] ?? 'production';

    switch ($env) {
        case 'local':
        case 'staging':
            warning('Force <fg=bright-red>APP_DEBUG=true</>');
            setenv('APP_DEBUG', 'true');
            break;
        case 'production':
            info('Force <fg=green>APP_DEBUG=false</>');
            setenv('APP_DEBUG', 'false');
            break;
        default:
            warning('Unknown environment: <fg=red>'.$env.'</>, defaulting to APP_DEBUG=<fg=green>false</>');
            setenv('APP_DEBUG', 'false');
    }

    // Set DEFAULT_USER_MAIL from the --default-user-mail deployer option
    $defaultUserMail = input()->getOption('default-user-mail');
    if (! empty($defaultUserMail)) {
        info('Apply <fg=bright-magenta>DEFAULT_USER_MAIL='.$defaultUserMail.'</>');
        setenv('DEFAULT_USER_MAIL', $defaultUserMail);
    }

    // Set DEFAULT_USER_NAME from the --default-user-name deployer option
    $defaultUserName = input()->getOption('default-user-name');
    if (! empty($defaultUserName)) {
        info('Apply <fg=bright-magenta>DEFAULT_USER_NAME='.$defaultUserName.'</>');
        setenv('DEFAULT_USER_NAME', $defaultUserName);
    }

    writeln('');
})->addAfter('artisan:key:generate');

// Run this task before caching the configuration
before('artisan:config:cache', 'deploy:set_env');
