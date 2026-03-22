<?php

namespace Perspikapps\FilamentGithubApp\Commands;

use Illuminate\Console\Command;

/**
 * Create or update a GitHub App from CLI options or a JSON file.
 */
class CreateGithubAppCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'filament-github-app:create-app
                            {--name= : GitHub App display name}
                            {--client-id= : GitHub App OAuth client ID}
                            {--client-secret= : GitHub App OAuth client secret}
                            {--webhook-secret= : GitHub App webhook secret}
                            {--private-key= : GitHub App private key in PEM format}
                            {--metadata= : JSON string metadata payload}
                            {--file= : Path to JSON file containing app payload}
                            {--module= : Module name used for visibility rules}
                            {--tenants=* : Tenant identifiers (related keys or tenant IDs)}
                            {--force : Update existing app when client ID already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or update a GitHub App using CLI options or a JSON file';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $arguments = [
            '--name' => $this->option('name'),
            '--client-id' => $this->option('client-id'),
            '--client-secret' => $this->option('client-secret'),
            '--webhook-secret' => $this->option('webhook-secret'),
            '--private-key' => $this->option('private-key'),
            '--metadata' => $this->option('metadata'),
            '--file' => $this->option('file'),
            '--module' => $this->option('module'),
            '--tenants' => $this->option('tenants') ?: [],
            '--force' => (bool) $this->option('force'),
        ];

        return $this->call('github-app:create-app', $arguments);
    }
}
