<?php

declare(strict_types=1);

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
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
