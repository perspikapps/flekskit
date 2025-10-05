<?php

namespace Modules\Adikt\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Modules\Adikt\Models\Ad;
use Modules\Adikt\Models\Token;
use Modules\Adikt\Policies\AdPolicy;
use Modules\Adikt\Policies\TokenPolicy;

/**
 * Auth Service Provider
 *
 * @package Modules\Adikt\Providers
 * @description Registers authorization policies for the module
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Ad::class => AdPolicy::class,
        Token::class => TokenPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
