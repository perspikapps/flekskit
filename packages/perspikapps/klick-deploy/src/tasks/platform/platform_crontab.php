<?php

declare(strict_types=1);

namespace Deployer;

require_once 'contrib/crontab.php';

/**
 * Setup crontab jobs for Laravel application
 *
 * This task configures essential cron jobs:
 * - Queue restart every hour to prevent memory leaks
 * - Schedule runner every minute for Laravel's task scheduler
 */
set('crontab:use_sudo', false);
set('crontab:identifier', static function () {
    return get('alias');
});
set(
    'bin/flock',
    static function () {
        $lockid = substr(md5(get('alias')), 0, 8);

        return "/usr/bin/flock -w 30 {{deploy_path}}/shared/.{$lockid}.lock";
    }
);

set(
    'bin/php-artisan',
    static function () {
        return 'cd {{deploy_path}}/current && {{bin/flock}} {{bin/php}} artisan';
    }
);

desc('Setup crontab jobs for Laravel application');
task('platform:crontab', static function (): void {
    writeLn('Setting up crontab jobs...');
    invoke('crontab:sync');
})->limit(1);

after('deploy:symlink', 'platform:crontab');
