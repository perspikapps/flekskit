<?php

namespace Modules\SynoPkgHub\Console\Commands;

use Illuminate\Console\Command;

class InstallGithubAppCommand extends Command
{
    protected $signature = 'synopkghub:install
                            {--enabled-domain= : Domain where this app is enabled}
                            {--force : Force update if app already exists}';

    protected $description = 'Create or update the SynoPkgHub GitHub App from module config';

    public function handle(): int
    {
        $appConfig = config('synopkghub.github-app', []);
        $enabledDomain = $this->option('enabled-domain') ?: data_get($appConfig, 'enabled_domain');

        if (blank($enabledDomain)) {
            $enabledDomain = parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST);
        }

        if (blank($enabledDomain)) {
            $this->error('Missing required enabled domain. Set synopkghub.github-app.enabled_domain or pass --enabled-domain=domain.tld');

            return self::FAILURE;
        }

        $arguments = [
            '--name' => data_get($appConfig, 'name', 'SynoPkgHub'),
            '--client-id' => data_get($appConfig, 'client_id'),
            '--client-secret' => data_get($appConfig, 'client_secret'),
            '--webhook-secret' => data_get($appConfig, 'webhook_secret'),
            '--private-key' => data_get($appConfig, 'private_key'),
            '--enabled-domain' => (string) $enabledDomain,
        ];

        if ($this->option('force')) {
            $arguments['--force'] = true;
        }

        return $this->call('github-app:create-app', $arguments);
    }
}
