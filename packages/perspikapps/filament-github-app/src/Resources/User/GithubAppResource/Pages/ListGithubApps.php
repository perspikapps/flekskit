<?php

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
