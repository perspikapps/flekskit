<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;

class CreateGithubApp extends CreateRecord
{
    protected static string $resource = GithubAppResource::class;
}
