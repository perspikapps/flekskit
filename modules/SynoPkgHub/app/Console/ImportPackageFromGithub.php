<?php

namespace Modules\SynoPkgHub\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;
use Exception;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Actions\ImportPackageFromGithubAction;

class ImportPackageFromGithub extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'SynoPkgHub:import-github {repository} {token?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import the latest package from a GitHub repository, using the latest release and its assets as builds';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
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
