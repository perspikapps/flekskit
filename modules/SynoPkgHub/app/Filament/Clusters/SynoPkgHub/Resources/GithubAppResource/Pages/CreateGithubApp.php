<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource;

class CreateGithubApp extends CreateRecord
{
    protected static string $resource = GithubAppResource::class;
}
