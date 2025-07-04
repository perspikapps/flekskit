<?php

namespace Deployer;

use Symfony\Component\Console\Input\InputOption;

desc('Get local smtp server');

option('default-user-mail', null, InputOption::VALUE_OPTIONAL, 'Default user email');
option('default-user-name', null, InputOption::VALUE_OPTIONAL, 'Default user name');

// Define a task to add a subdomain if it doesn't already exist
task('cpanel:smtp', function () {

    $servers = uapi('Chkservd', 'get_exim_ports', null);

    // Set environment variables for the smtp server
    setenv('MAIL_MAILER', 'smtp');
    setenv('MAIL_HOST', get('alias'));
    setenv('MAIL_PORT', $servers->data->ports[0]);
    setenv('MAIL_USERNAME', null);
    setenv('MAIL_PASSWORD', null);
    setenv('MAIL_ENCRYPTION', null);

    // Email config
    setenv('DEFAULT_USER_MAIL', ! empty(input()->getOption('default-user-mail')) ? input()->getOption('default-user-mail') : getenv('DEFAULT_USER_MAIL'));
    setenv('DEFAULT_USER_NAME', ! empty(input()->getOption('default-user-name')) ? input()->getOption('default-user-name') : getenv('DEFAULT_USER_NAME'));

    info('SMTP server <fg=bright-magenta>localhost:'.$servers->data->ports[0].'</> configured');
})->select('type=cpanel&mail=smtp');

// Ensure the subdomain task runs after the release task
after('deploy:release', 'cpanel:smtp');
