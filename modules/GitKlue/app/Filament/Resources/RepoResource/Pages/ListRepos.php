<?php

/**
 * ListRepos Page
 *
 * @description Lists the repositories users have connected to GitKlue.
 */

namespace Modules\GitKlue\Filament\Resources\RepoResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\GitKlue\Filament\Resources\RepoResource;

class ListRepos extends ListRecords
{
    protected static string $resource = RepoResource::class;
}
