<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;

/**
 * Edit page for GitHub App Visibility records.
 */
class EditGithubAppVisibility extends EditRecord
{
    protected static string $resource = GithubAppVisibilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
