<?php

/**
 * GitHubAppServiceProvider
 *
 * @description Service provider for the Laravel GitHub App package using Spatie's Laravel Package Tools.
 */

namespace Perspikapps\LaravelGithubApp;

use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class GitHubAppServiceProvider extends PackageServiceProvider
{
    /**
     * Configure the Laravel GitHub App package.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-github-app')
            ->hasConfigFile('github-app')
            ->hasMigration('create_github_app_tables')
            ->hasRoute('web')
            ->hasViews()
            ->hasInstallCommand(
                function (InstallCommand $command) {
                    $command
                        ->publishConfigFile()
                        ->publishAssets()
                        ->publishMigrations()
                        ->copyAndRegisterServiceProviderInApp();
                }
            );
    }

    /**
     * Register any package services.
     */
    public function packageRegistered(): void
    {
        // Register the GitHubApp singleton
        $this->app->singleton('github-app', function ($app) {
            return new GitHubApp($app);
        });
    }

    /**
     * Bootstrap any package services.
     */
    public function packageBooted(): void {}

    /**
     * Returns the migration filename with timestamp.
     *
     * @param  string  $migrationFileName
     */
    protected function getMigrationFilename($migrationFileName): string
    {
        $timestamp = date('Y_m_d_His');

        return database_path("migrations/{$timestamp}_{$migrationFileName}");
    }
}
