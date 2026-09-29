<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource;
use Modules\Kontext\Filament\Concerns\KeepsHostSecrets;

class CreateFlyAccount extends CreateRecord
{
    use KeepsHostSecrets;

    protected static string $resource = FlyAccountResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($this->mergeCredentials($data), [
            'team_id' => Filament::getTenant()->getKey(),
            'driver' => DriverType::Fly,
            'endpoint' => 'https://api.machines.dev/v1',
            'network' => filled($data['network'] ?? null) ? $data['network'] : null,
            'is_builder' => false,
        ]);
    }
}
