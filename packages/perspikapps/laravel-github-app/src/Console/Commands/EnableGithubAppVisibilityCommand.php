<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

class EnableGithubAppVisibilityCommand extends ManageGithubAppVisibilityCommand
{
    protected $signature = 'github-app:enable-app
                            {--module= : Module name used for visibility rules}
                            {--app-id= : GitHub App database ID}
                            {--client-id= : GitHub App client ID}
                            {--name= : GitHub App name}
                            {--tenants=* : Tenant identifiers (related keys or tenant IDs)}
                            {--all-tenants : Apply to all tenants}';

    protected $description = 'Enable GitHub App visibility for one or more tenants';

    protected function targetEnabledState(): bool
    {
        return true;
    }
}
