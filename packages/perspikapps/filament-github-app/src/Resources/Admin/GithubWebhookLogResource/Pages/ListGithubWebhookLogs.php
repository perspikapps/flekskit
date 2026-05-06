<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource;

class ListGithubWebhookLogs extends ListRecords
{
    protected static string $resource = GithubWebhookLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
