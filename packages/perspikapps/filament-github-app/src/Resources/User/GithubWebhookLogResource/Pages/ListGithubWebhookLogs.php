<?php

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource;

class ListGithubWebhookLogs extends ListRecords
{
    protected static string $resource = GithubWebhookLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
