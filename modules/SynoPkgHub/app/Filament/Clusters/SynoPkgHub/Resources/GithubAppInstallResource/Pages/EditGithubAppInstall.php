<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppInstallResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubAppInstallResource;

class EditGithubAppInstall extends EditRecord
{
    protected static string $resource = GithubAppInstallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
