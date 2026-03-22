<?php

namespace Modules\SynoPkgHub\Console\Commands;

use Illuminate\Console\Command;

class InstallGithubAppCommand extends Command
{
    protected $signature = 'synopkghub:install
                            {--tenants=* : Tenant identifiers (related keys or tenant IDs)}
                            {--force : Force update if app already exists}';

    protected $description = 'Create or update the SynoPkgHub GitHub App from module config';

    public function handle(): int
    {
        $appConfig = config('synopkghub.github-app', []);

        $arguments = [
            '--name' => data_get($appConfig, 'name', 'SynoPkgHub'),
            '--module' => 'SynoPkgHub',
            '--client-id' => data_get($appConfig, 'client_id'),
            '--client-secret' => data_get($appConfig, 'client_secret'),
            '--webhook-secret' => data_get($appConfig, 'webhook_secret'),
            '--private-key' => data_get($appConfig, 'private_key'),
            '--tenants' => $this->option('tenants') ?: [],
        ];

        if ($this->option('force')) {
            $arguments['--force'] = true;
        }

        return $this->call('github-app:create-app', $arguments);
    }
}
