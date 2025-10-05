<?php

namespace Modules\Monkey\Filament\Clusters;

use Filament\Clusters\Cluster;

/**
 * Monkey Cluster
 *
 * @package Modules\Monkey\Filament\Clusters
 * @description Main cluster for Monkey module resources
 */
class Monkey extends Cluster
{
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationLabel = 'Token Banking';

    protected static ?int $navigationSort = 100;
}
