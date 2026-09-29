<?php

namespace Perspikapps\FilamentFlyio;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Perspikapps\FilamentFlyio\Pages\FlyTokenPage;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;

/**
 * Registers the Fly.io UI, split by audience like filament-github-app:
 *
 * - the superadmin panel (`filament-flyio.admin_panel`, `admin` by default,
 *   already restricted to administrators) gets the Fly.io control panel:
 *   every account, apps, machines, secrets, IPs, volumes and certificates;
 * - every other panel only gets the tenant "Fly.io token" page, where the
 *   tenant owner connects the team's own Fly.io organisation.
 */
class FilamentFlyioPlugin implements Plugin
{
    public function getId(): string
    {
        return FilamentFlyioServiceProvider::$name;
    }

    public function register(Panel $panel): void
    {
        if ($panel->getId() === config('filament-flyio.admin_panel', 'admin')) {
            $panel->resources([FlyAccountResource::class]);

            return;
        }

        $panel->pages([FlyTokenPage::class]);
    }

    public function boot(Panel $panel): void {}

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return filament(app(static::class)->getId());
    }
}
