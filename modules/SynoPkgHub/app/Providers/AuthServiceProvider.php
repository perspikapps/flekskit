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

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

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
