<?php

namespace Modules\SynoPkgHub\Console;

use Illuminate\Console\Command;
use Modules\SynoPkgHub\Actions\ImportRelease;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * Artisan command to import a specific GitHub release tag for a repository.
 *
 * Calls ImportRelease directly (not via ImportReleaseJob/RequestReleaseImport)
 * since an operator running this wants an immediate, synchronous result
 * regardless of watch_enabled or the team's prerelease policy - those gates
 * exist to filter automatic triggers, not a deliberate CLI invocation.
 */
class ImportReleaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synopkghub:import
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
        $path = $this->argument('repository');
        $tag = $this->argument('tag');
        $teamId = (int) $this->argument('team_id');

        $repositoryUrl = str_starts_with($path, 'https://github.com/')
            ? rtrim($path, '/')
            : "https://github.com/{$path}";

        $repository = PackageGitRepository::where('url', $repositoryUrl)->where('team_id', $teamId)->first();

        if (! $repository) {
            $this->error("No PackageGitRepository record found for {$repositoryUrl} and team {$teamId}.");

            return 1;
        }

        try {
            $result = (new ImportRelease)->handle($repository->id, $tag, 'command');
        } catch (\Exception $e) {
            $this->error('Import failed: '.$e->getMessage());

            return 1;
        }

        $this->info("Import complete — .spk assets found: {$result['spk_assets']}, builds ready: {$result['builds_ready']}");

        if ($result['status'] === VersionStatus::Missing) {
            $this->warn('No .spk assets were found for this release tag.');
        } elseif ($result['status'] === VersionStatus::Failed) {
            $this->warn('spk asset(s) were found but none could be downloaded or parsed.');
        }

        return 0;
    }
}
