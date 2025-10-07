<?php

namespace Modules\Reflekt\Filament\Clusters;

use Filament\Clusters\Cluster;

/**
 * Reflekt Cluster
 *
 * @package Modules\Reflekt\Filament\Clusters
 * @description Cluster for organizing Reflekt module resources
 */
class Reflekt extends Cluster
{
    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationLabel = 'Reflekt';

    protected static ?int $navigationSort = 100;
}
