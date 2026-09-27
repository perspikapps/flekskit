<?php

namespace Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;

class CreateRuntimeHost extends CreateRecord
{
    protected static string $resource = RuntimeHostResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['credentials'] = array_filter((array) ($data['credentials'] ?? []), 'filled');

        return $data;
    }
}
