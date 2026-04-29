<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Filament\Clusters;

use Filament\Clusters\Cluster;
use Nwidart\Modules\Facades\Module;

class SynoPkgHub extends Cluster
{
    public static function getModuleName(): string
    {
        return 'SynoPkgHub';
    }

    public static function getModule(): \Nwidart\Modules\Module
    {
        return Module::findOrFail(static::getModuleName());
    }

    public static function getNavigationLabel(): string
    {
        return __('Syno Pkg Hub');
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-squares-2x2';
    }
}
