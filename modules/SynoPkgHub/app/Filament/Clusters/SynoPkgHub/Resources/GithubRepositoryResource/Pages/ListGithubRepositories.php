<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource;

/**
 * Listing page for team GitHub repository declarations.
 *
 * Displays all GitHub repositories declared by the current team
 * and provides a header action to declare new ones.
 */
class ListGithubRepositories extends ListRecords
{
    protected static string $resource = GithubRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
