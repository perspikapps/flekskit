<?php

namespace Modules\Skedulr\Filament\Clusters;

use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;

/**
 * Skedulr Cluster
 *
 * @description Filament cluster for grouping Skedulr-related resources
 */
class Skedulr extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Skedulr';

    protected static ?int $navigationSort = 100;

    protected static ?string $slug = 'skedulr';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
}
