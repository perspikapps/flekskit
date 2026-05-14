<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource;

class EditGithubRepository extends EditRecord
{
    protected static string $resource = GithubRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
