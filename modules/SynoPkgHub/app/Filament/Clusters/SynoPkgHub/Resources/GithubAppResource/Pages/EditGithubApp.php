<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppResource;

class EditGithubApp extends EditRecord
{
    protected static string $resource = GithubAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
