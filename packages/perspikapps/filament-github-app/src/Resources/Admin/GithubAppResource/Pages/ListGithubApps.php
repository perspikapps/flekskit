<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;

class ListGithubApps extends ListRecords
{
    protected static string $resource = GithubAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
