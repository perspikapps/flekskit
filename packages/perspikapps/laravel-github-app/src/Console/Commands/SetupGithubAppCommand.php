<?php

declare(strict_types=1);

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppConfig;

/**
 * GitHub App Setup Command
 *
 * @description Generic command to set up GitHub App configuration.
 * This command can be used by any module or application that uses the Laravel GitHub App package.
 */
class SetupGithubAppCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'github-app:setup 
                           {--sync : Sync all apps from config file to database}
                           {--force : Force sync even for overwritten records}';

    /**
     * The console command description.
     */
    protected $description = 'Sync GitHub App configurations from config file to database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->syncConfigToDatabase();

        $this->newLine();
        $this->info('GitHub App setup completed successfully!');

        return Command::SUCCESS;
    }

    /**
     * Sync GitHub App configurations from config file to database.
     */
    protected function syncConfigToDatabase(): void
    {
        $action = new SyncGithubAppConfig();
        $action->handle($this, (bool) $this->option('force'));
    }
}
