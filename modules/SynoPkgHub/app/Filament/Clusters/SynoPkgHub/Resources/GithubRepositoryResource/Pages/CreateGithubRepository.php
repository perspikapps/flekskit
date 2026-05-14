<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource;

/**
 * Creation page for declaring a new GitHub repository for the current team.
 *
 * Automatically injects the current tenant's team_id before the record is
 * persisted, ensuring the repository is always saved against the active team.
 */
class CreateGithubRepository extends CreateRecord
{
    protected static string $resource = GithubRepositoryResource::class;

    /**
     * Automatically set team_id from the current tenant before saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['team_id'] = Filament::getTenant()->id;

        return $data;
    }
}
