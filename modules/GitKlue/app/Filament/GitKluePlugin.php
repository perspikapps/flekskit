<?php

/**
 * GitKluePlugin
 *
 * @description Registers GitKlue's Filament resources. The user-facing product
 *              is the mobile web app under /gitklue; this plugin exposes the
 *              support view - who connected what, and what they paid for.
 */

namespace Modules\GitKlue\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class GitKluePlugin implements Plugin
{
    use ModuleFilamentPlugin;

    /**
     * The module this plugin belongs to.
     */
    public function getModuleName(): string
    {
        return 'GitKlue';
    }

    /**
     * The plugin identifier.
     */
    public function getId(): string
    {
        return 'gitklue';
    }

    /**
     * Boot the plugin into a panel.
     */
    public function boot(Panel $panel): void {}
}
