<?php

namespace Modules\SynoPkgHub\Console\Commands;

use Illuminate\Console\Command;

/**
 * SynoPkgHub GitHub App Setup Command
 *
 * @description Wrapper command for setting up GitHub App configuration specifically for SynoPkgHub module.
 * This command delegates to the generic github-app:setup command with SynoPkgHub-specific parameters.
 */
class SetupGithubAppCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'synopkghub:setup-github-app 
                           {--force : Force setup even if app already exists}
                           {--visibility-only : Only set up visibility rules}';

    /**
     * The console command description.
     */
    protected $description = 'Set up GitHub App configuration for SynoPkgHub module';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Setting up GitHub App for SynoPkgHub module...');
        $this->newLine();

        // Prepare arguments for the generic command
        $arguments = [
            '--module' => 'SynoPkgHub',
        ];

        if ($this->option('force')) {
            $arguments['--force'] = true;
        }

        if ($this->option('visibility-only')) {
            $arguments['--visibility-only'] = true;
        }

        // Call the generic GitHub App setup command
        $exitCode = $this->call('github-app:setup', $arguments);

        if ($exitCode === Command::SUCCESS) {
            $this->newLine();
            $this->info('🎉 SynoPkgHub GitHub App setup completed!');
            $this->newLine();
            $this->displaySynoPkgHubSpecificSteps();
        }

        return $exitCode;
    }

    /**
     * Display SynoPkgHub-specific next steps.
     */
    private function displaySynoPkgHubSpecificSteps(): void
    {
        $this->info('🎯 SynoPkgHub Next Steps:');
        $this->line('   1. Visit the admin panel to manage GitHub Apps globally');
        $this->line('   2. Tenant owners can now install the GitHub App for their repositories');
        $this->line('   3. Use the SynoPkgHub cluster in the tenant panel to manage installations');
        $this->line('   4. Configure Synology package repository settings');
        $this->newLine();
        $this->info('📚 Documentation:');
        $this->line('   • See Laravel GitHub App package docs for detailed setup');
        $this->line('   • Check Filament GitHub App package for UI customization');
        $this->newLine();
        $this->info('💡 SynoPkgHub Commands:');
        $this->line('   • php artisan synopkghub:setup-github-app --visibility-only');
        $this->line('   • php artisan synopkghub:setup-github-app --force');
    }
}
