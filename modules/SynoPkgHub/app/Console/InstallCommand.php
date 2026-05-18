<?php

namespace Modules\SynoPkgHub\Console;

use Illuminate\Console\Command;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

class InstallCommand extends Command
{
    protected $signature = 'synopkghub:install
                            {--force : Force update even for overwritten records}';

    protected $description = 'Sync the SynoPkgHub GitHub App from config to database';

    public function handle(): int
    {
        $arguments = [];

        if ($this->option('force')) {
            $arguments['--force'] = true;
        }

        GithubApp::registerConfig('synopkghub');

        return $this->call('github-app:setup', $arguments);
    }
}
