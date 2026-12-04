<?php

namespace App\Providers;

use App\Actions\Fortify\StartFirstUserWindow;
use App\Macros\ModuleMacros;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app(PermissionRegistrar::class)
            ->setPermissionClass(Permission::class)
            ->setRoleClass(Role::class);

        app(StartFirstUserWindow::class)->handle();

        // Register Module macros
        ModuleMacros::register();

        // Register a global gate for super admin access
        Gate::before(
            function ($user, $ability) {
                return $user->hasRole(config('filament-shield.super_admin.name', 'super-admin')) ? true : null;
            }
        );
    }
}
