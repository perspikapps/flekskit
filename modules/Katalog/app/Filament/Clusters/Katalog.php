<?php

namespace Modules\Katalog\Filament\Clusters;

use Filament\Clusters\Cluster;
use Nwidart\Modules\Facades\Module;

class Katalog extends Cluster
{
    public static function getModuleName(): string
    {
        return 'Katalog';
    }

    public static function getModule(): \Nwidart\Modules\Module
    {
        return Module::findOrFail(static::getModuleName());
    }

    public static function getNavigationLabel(): string
    {
        return __('Katalog');
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-book-open';
    }
    
    protected static ?int $navigationSort = 200;
}
