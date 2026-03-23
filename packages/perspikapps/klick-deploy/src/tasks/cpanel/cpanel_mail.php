<?php

namespace Deployer;

use Exception;
use Symfony\Component\Console\Input\InputOption;

desc('Configure cPanel mail server with account verification');

option('default-user-mail', null, InputOption::VALUE_OPTIONAL, 'Default user email');
option('default-user-name', null, InputOption::VALUE_OPTIONAL, 'Default user name');

// Define a task to configure mail server and ensure mailer account exists
task('cpanel:mail', function () {

    $appDomain = get('alias');
    $clientSettings = uapi('Email', 'get_client_settings', null);
    $smtpHost = $clientSettings->data->smtp_host ?? $appDomain;
    $smtpPort = $clientSettings->data->smtp_port ?? null;

    if (empty($smtpPort)) {
        $servers = uapi('Chkservd', 'get_exim_ports', null);
        $smtpPort = $servers->data->ports[0] ?? 25;
        warning('Could not resolve SMTP port from Email::get_client_settings, falling back to Exim port lookup.');
    }

    $mailerEmail = 'mailer@'.$appDomain;

    // Check if mailer email account exists
    info("Checking if email account <fg=bright-cyan>{$mailerEmail}</> exists...");
    $emailAccounts = uapi('Email', 'list_pops', ['domain' => $appDomain]);
    $mailerExists = false;

    if (isset($emailAccounts->data)) {
        info('Found <fg=bright-yellow>'.count($emailAccounts->data)."</> email accounts for domain <fg=bright-cyan>{$appDomain}</>");
        foreach ($emailAccounts->data as $account) {
            if ($account->email === $mailerEmail) {
                $mailerExists = true;
                info("Found existing mailer account: <fg=bright-green>{$mailerEmail}</>");
                break;
            }
        }
        if (! $mailerExists) {
            info("Mailer account <fg=bright-cyan>{$mailerEmail}</> not found in existing accounts");
        }
    } else {
        info("No email accounts found for domain <fg=bright-cyan>{$appDomain}</>");
    }

    // Create mailer account if it doesn't exist
    if (! $mailerExists) {
        $randomPassword = bin2hex(random_bytes(16)); // Generate random 32-character password

        $createResult = uapi('Email', 'add_pop', [
            'domain' => $appDomain,
            'email' => 'mailer',
            'password' => $randomPassword,
            'quota' => 0, // Unlimited quota
        ]);

        if ($createResult->status === 1) {
            info("Created email account <fg=bright-green>{$mailerEmail}</> with random password");
            setenv('MAIL_USERNAME', $mailerEmail);
            setenv('MAIL_PASSWORD', $randomPassword);
        } else {
            throw new Exception("Failed to create email account {$mailerEmail}: ".($createResult->errors[0] ?? 'Unknown error'));
        }
    } else {
        info("Email account <fg=bright-green>{$mailerEmail}</> already exists");
        setenv('MAIL_USERNAME', $mailerEmail);
        // Password should be retrieved from existing env or manually configured
        if (! getenv('MAIL_PASSWORD')) {
            warning("MAIL_PASSWORD not set for existing account {$mailerEmail}. Please configure manually.");
        }
    }

    // Set environment variables for the smtp server
    setenv('MAIL_MAILER', 'smtp');
    setenv('MAIL_HOST', $smtpHost);
    setenv('MAIL_PORT', $smtpPort);
    setenv('MAIL_ENCRYPTION', null);

    // Email config
    setenv('DEFAULT_USER_MAIL', ! empty(input()->getOption('default-user-mail')) ? input()->getOption('default-user-mail') : getenv('DEFAULT_USER_MAIL'));
    setenv('DEFAULT_USER_NAME', ! empty(input()->getOption('default-user-name')) ? input()->getOption('default-user-name') : getenv('DEFAULT_USER_NAME'));

    info('Mail server <fg=bright-magenta>'.$smtpHost.':'.$smtpPort.'</> configured with account <fg=bright-green>'.$mailerEmail.'</>');
})->select('type=cpanel&mail=smtp');

// Ensure the mail task runs after the release task
after('deploy:release', 'cpanel:mail');
