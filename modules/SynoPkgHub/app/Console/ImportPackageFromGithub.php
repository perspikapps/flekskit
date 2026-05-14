<?php

namespace Modules\SynoPkgHub\Console;

use Illuminate\Console\Command;
use Modules\SynoPkgHub\Actions\ImportPackage;

/**
 * Artisan command to import a specific GitHub release tag for a repository.
 *
 * @package Modules\SynoPkgHub\Console
 */
class ImportPackageFromGithub extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'SynoPkgHub:import-github
                            {repository : GitHub repository path (owner/repo) or full URL}
                            {tag : Release tag to import (e.g. v1.2.3)}
                            {team_id : ID of the team this import is scoped to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import a specific GitHub release tag as package builds for a team';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $tag = $this->argument('tag');
        $teamId = (int) $this->argument('team_id');

        try {
            $result = (new ImportPackage)->handle($repository, $tag, $teamId, 'command');
        } catch (\Exception $e) {
            $this->error('Import failed: '.$e->getMessage());

            return 1;
        }

        $this->info("Import complete — packages found: {$result['packages_found']}, builds created: {$result['builds_created']}");

        if ($result['missing']) {
            $this->warn('No .spk assets were found for this release tag.');
        }

        return 0;
    }
}

