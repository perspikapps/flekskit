<?php

namespace Modules\SynoPkgHub\Console;

use App\Models\Team;
use Illuminate\Console\Command;
use Modules\SynoPkgHub\Actions\GenerateCatalogToken;

/**
 * Artisan command to generate a named catalog access token for a team.
 */
class GenerateTokenCommand extends Command
{
    protected $signature = 'synopkghub:generate-token
                            {team_id : ID of the team the token belongs to}
                            {name : A label for the token (e.g. "Office NAS")}
                            {--token= : Use this exact plaintext value instead of generating a random one}
                            {--user_id= : ID of the user credited with generating the token}';

    protected $description = 'Generate a named Synology catalog access token for a team';

    public function handle(): int
    {
        $teamId = (int) $this->argument('team_id');

        if (! Team::find($teamId)) {
            $this->error("Team #{$teamId} not found.");

            return self::FAILURE;
        }

        $userId = $this->option('user_id') !== null ? (int) $this->option('user_id') : null;

        ['plainToken' => $plainToken] = (new GenerateCatalogToken)->handle(
            $teamId,
            $userId,
            $this->argument('name'),
            $this->option('token')
        );

        $this->info('Token generated - copy it now, it will not be shown again:');
        $this->line($plainToken);

        return self::SUCCESS;
    }
}
