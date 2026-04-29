<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Console\Commands;

use Illuminate\Console\Command;

class InstallGithubAppCommand extends Command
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

        return $this->call('github-app:setup', $arguments);
    }
}
