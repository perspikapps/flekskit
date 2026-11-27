<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppVisibility;

/**
 * GitHub App Visibility Setup Command.
 *
 * Reads `visibility` from `config('github-app.app.*.visibility')` and creates
 * or updates GithubAppVisibility records accordingly.
 *
 * Apps with `visibility = 'public'` get a visibility record for every tenant.
 * All others are left unchanged (opt-in default).
 *
 * Example usage:
 *   php artisan github-app:setup-visibility
 */
class SetupGithubAppVisibilityCommand extends Command
{
    protected $signature = 'github-app:setup-visibility';

    protected $description = 'Sync GitHub App visibility settings from config to database';

    public function handle(): int
    {
        $results = app(SyncGithubAppVisibility::class)->handle($this);

        $this->newLine();
        $this->info('Visibility sync complete.');
        $this->line("  Created : {$results['created']}");
        $this->line("  Updated : {$results['updated']}");

        if ($results['skipped'] > 0) {
            $this->warn("  Skipped : {$results['skipped']}");
        }

        return Command::SUCCESS;
    }
}
