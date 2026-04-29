<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource;

class CreateGithubAppInstall extends CreateRecord
{
    protected static string $resource = GithubAppInstallResource::class;
}
