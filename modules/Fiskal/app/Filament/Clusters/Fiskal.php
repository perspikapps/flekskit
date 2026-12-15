<?php

namespace Modules\Fiskal\Filament\Clusters;

use Filament\Clusters\Cluster;

/**
 * Fiskal cluster: the calendar, what it adds up to, and what it is allowed to.
 */
class Fiskal extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-europe-africa';

    protected static ?string $navigationLabel = 'Fiskal';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'fiskal';
}
