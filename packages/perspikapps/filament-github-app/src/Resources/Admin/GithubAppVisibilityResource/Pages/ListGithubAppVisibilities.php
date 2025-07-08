<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;

class ListGithubAppVisibilities extends ListRecords
{
    protected static string $resource = GithubAppVisibilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\CreateAction::make(),
        ];
    }
}
