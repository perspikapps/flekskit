<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Console;

use Illuminate\Console\Command;
use Modules\SynoPkgHub\Actions\ImportPackageFromGithubAction;

class ImportPackageFromGithub extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected string $signature = 'SynoPkgHub:import-github {repository} {token?}';

    /**
     * The console command description.
     */
    protected string $description = 'Import the latest package from a GitHub repository, using the latest release and its assets as builds';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $token = $this->argument('token');

        $action = new ImportPackageFromGithubAction();
        $result = $action->execute($repository, $token);

        if ($result['status'] === 'error') {
            $this->error($result['message']);

            return 1;
        }

        $this->info($result['message']);

        return 0;
    }
}
