<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource;
use Modules\Kontext\Filament\Concerns\KeepsHostSecrets;

class EditFlyAccount extends EditRecord
{
    use KeepsHostSecrets;

    protected static string $resource = FlyAccountResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->fillCredentialsWithoutSecrets($data);
    }

    /**
     * Only the fields of this form may change: never the owner, driver or endpoint.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = $this->mergeCredentials($data, $this->getRecord()->credentials ?? []);
        $data['network'] = filled($data['network'] ?? null) ? $data['network'] : null;

        return collect($data)->only(['name', 'credentials', 'region', 'network', 'max_containers', 'is_active'])->all();
    }
}
