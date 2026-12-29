<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Arr;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;

class ViewGithubTarget extends ViewRecord
{
    protected static string $resource = GithubTargetResource::class;

    /**
     * Keep stored tokens out of the Livewire state sent to the browser.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return Arr::except($data, ['access_token', 'refresh_token']);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
