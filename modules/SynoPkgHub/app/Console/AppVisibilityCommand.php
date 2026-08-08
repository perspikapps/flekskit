<?php

namespace Modules\SynoPkgHub\Console;

use Illuminate\Console\Command;

/**
 * Artisan command to set or unset a team's visibility for the SynoPkgHub
 * GitHub App - the opt-in gate controlling whether that team can see/connect
 * the app on the GitHub connections page. Proxies to the laravel-github-app
 * package's generic command, mirroring InstallCommand's proxy-call pattern.
 */
class AppVisibilityCommand extends Command
{
    protected $signature = 'synopkghub:app-visibility
                            {github_app_id : The GitHub App ID}
                            {team_id : The team ID}
                            {--off : Disable visibility instead of enabling it}';

    protected $description = 'Set or unset a team\'s visibility for the SynoPkgHub GitHub App';

    public function handle(): int
    {
        $arguments = [
            'github_app_id' => $this->argument('github_app_id'),
            'tenant_id' => $this->argument('team_id'),
        ];

        if ($this->option('off')) {
            $arguments['--off'] = true;
        }

        return $this->call('github-app:set-visibility', $arguments);
    }
}
