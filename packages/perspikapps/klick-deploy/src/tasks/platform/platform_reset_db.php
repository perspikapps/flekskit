<?php

namespace Deployer;

use Symfony\Component\Console\Input\InputOption;

// Define an option to specify the application version during deployment
option('app-version', null, InputOption::VALUE_REQUIRED, 'App version being deployed');
option('default-user-mail', null, InputOption::VALUE_OPTIONAL, 'Default user email');

/**
 * Task to reset database for unstable deployments.
 *
 * This task runs migrate:fresh --seed to completely refresh the database and resets admin password.
 * It only runs when deploying an unstable version (semver with prerelease tag).
 */
desc('Reset database for unstable deployments');
task('platform:resetdb', function () {
    // Determine the application version
    if (input()->hasOption('app-version') && ! empty(input()->getOption('app-version'))) {
        $version = input()->getOption('app-version');
    } elseif (getenv('APP_VERSION') !== false) {
        $version = getenv('APP_VERSION');
    } else {
        // If no version is provided, skip database refresh
        info('No version provided - skipping database reset');
        return;
    }
    
    // Check if this is an unstable deployment (version contains a hyphen, indicating prerelease)
    // Examples: 1.0.0-alpha.1, 1.0.0-beta.2, 1.0.0-unstable.3, 1.0.0-pr.123
    if (strpos($version, '-') !== false) {
        info('Unstable version detected ('.$version.') - resetting database with migrate:fresh --seed');
        artisan('migrate:fresh --seed --force')();
        
        // Reset admin password and get credentials
        info('Resetting admin password...');
        $output = artisan('app:reset-admin --verify')();
        
        // Extract email and password from the output
        $outputLines = explode("\n", $output);
        $email = '';
        $password = '';
        
        foreach ($outputLines as $line) {
            if (strpos($line, 'Email:') !== false) {
                $email = trim(str_replace('Email:', '', $line));
            }
            if (strpos($line, 'Password:') !== false) {
                $password = trim(str_replace('Password:', '', $line));
            }
        }
        
        // Get the default user email (repo owner email)
        $defaultUserMail = '';
        if (input()->hasOption('default-user-mail') && ! empty(input()->getOption('default-user-mail'))) {
            $defaultUserMail = input()->getOption('default-user-mail');
        } elseif (getenv('DEFAULT_USER_MAIL') !== false) {
            $defaultUserMail = getenv('DEFAULT_USER_MAIL');
        }
        
        // Send credentials to repo owner email if available
        if (!empty($defaultUserMail) && !empty($email) && !empty($password)) {
            info('Admin credentials:');
            info('  Email: ' . $email);
            info('  Password: ' . $password);
            info('  Notification will be sent to: ' . $defaultUserMail);
            
            // Log the credentials for notification
            writeln('');
            writeln('<fg=green>═══════════════════════════════════════════════════════════════</>');
            writeln('<fg=green>Admin Credentials Reset - Send to: ' . $defaultUserMail . '</>');
            writeln('<fg=green>═══════════════════════════════════════════════════════════════</>');
            writeln('<fg=yellow>Email:</> <fg=white>' . $email . '</>');
            writeln('<fg=yellow>Password:</> <fg=white>' . $password . '</>');
            writeln('<fg=green>═══════════════════════════════════════════════════════════════</>');
            writeln('');
        } else {
            warning('Admin credentials generated but no notification email configured');
        }
    } else {
        info('Stable version detected ('.$version.') - skipping database reset');
    }
});

// Run after database is set up but before regular migrations
after('cpanel:database', 'platform:resetdb');
