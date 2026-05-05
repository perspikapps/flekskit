<?php

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource;

class ViewGithubWebhookLog extends ViewRecord
{
    protected static string $resource = GithubWebhookLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
