<?php

namespace Modules\Kontext\Filament\Clusters;

use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Nwidart\Modules\Facades\Module;

class Kontext extends Cluster
{
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getModuleName(): string
    {
        return 'Kontext';
    }

    public static function getModule(): \Nwidart\Modules\Module
    {
        return Module::findOrFail(static::getModuleName());
    }

    public static function getNavigationLabel(): string
    {
        return __('MCP Hosting');
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-server-stack';
    }
}
