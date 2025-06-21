<?php

/**
 * AuthServiceProvider for SynoPkgHub
 *
 * @description Registers policies for GithubApp and GithubInstall models.
 *
 * @author GitHub Copilot
 */

namespace Modules\SynoPkgHub\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstall;
use Perspikapps\LaravelGithubApp\Policies\GithubAppPolicy;
use Perspikapps\LaravelGithubApp\Policies\GithubInstallPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        GithubApp::class => GithubAppPolicy::class,
        GithubInstall::class => GithubInstallPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
    }
}
