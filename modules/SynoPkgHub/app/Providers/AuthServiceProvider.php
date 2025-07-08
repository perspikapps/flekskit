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
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Policies\GithubAppInstallPolicy;
use Perspikapps\LaravelGithubApp\Policies\GithubAppPolicy;
use Perspikapps\LaravelGithubApp\Policies\GithubAppVisibilityPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        GithubApp::class => GithubAppPolicy::class,
        GithubAppInstall::class => GithubAppInstallPolicy::class,
        GithubAppVisibility::class => GithubAppVisibilityPolicy::class,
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
