<?php

/**
 * GitKlue Cluster
 *
 * @description Filament cluster grouping the GitKlue support resources.
 */

namespace Modules\GitKlue\Filament\Clusters;

use Filament\Clusters\Cluster;

class GitKlue extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationLabel = 'GitKlue';

    protected static ?int $navigationSort = 110;

    protected static ?string $slug = 'gitklue';
}
