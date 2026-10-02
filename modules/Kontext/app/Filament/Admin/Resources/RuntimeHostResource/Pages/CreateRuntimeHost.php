<?php

namespace Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;
use Modules\Kontext\Filament\Concerns\KeepsHostSecrets;

class CreateRuntimeHost extends CreateRecord
{
    use KeepsHostSecrets;

    protected static string $resource = RuntimeHostResource::class;

    /**
     * Hosts created here are platform hosts, shared by every team.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->mergeCredentials($data) + ['team_id' => null];
    }
}
