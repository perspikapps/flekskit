<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource\Pages;

use Filament\Resources\Pages\ListRecords;

class ListGithubApps extends ListRecords
{
    protected static string $resource = 'Perspikapps\\FilamentGithubApp\\Resources\\User\\GithubAppResource';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
