<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;

/**
 * Create page for GitHub App Visibility records.
 */
class CreateGithubAppVisibility extends CreateRecord
{
    protected static string $resource = GithubAppVisibilityResource::class;
}
