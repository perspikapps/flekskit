<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;

class ViewGithubTarget extends ViewRecord
{
    protected static string $resource = GithubTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
