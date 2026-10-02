<?php

namespace Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;
use Modules\Kontext\Filament\Concerns\KeepsHostSecrets;

class EditRuntimeHost extends EditRecord
{
    use KeepsHostSecrets;

    protected static string $resource = RuntimeHostResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->fillCredentialsWithoutSecrets($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->mergeCredentials($data, $this->getRecord()->credentials ?? []);
    }
}
