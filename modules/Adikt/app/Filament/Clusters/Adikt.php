<?php

namespace Modules\Adikt\Filament\Clusters;

use Filament\Clusters\Cluster;
use Nwidart\Modules\Facades\Module;

class Adikt extends Cluster
{
    public static function getModuleName(): string
    {
        return 'Adikt';
    }

    public static function getModule(): \Nwidart\Modules\Module
    {
        return Module::findOrFail(static::getModuleName());
    }

    public static function getNavigationLabel(): string
    {
        return __('Adikt');
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-megaphone';
    }
}
