<?php

namespace Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;

/**
 * Credentials are hidden from serialisation, so the form is filled with the
 * non-secret ones only and secrets left blank are merged back from the record.
 */
class EditRuntimeHost extends EditRecord
{
    protected static string $resource = RuntimeHostResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['credentials'] = collect($this->getRecord()->credentials ?? [])
            ->except(RuntimeHostResource::SECRET_FIELDS)
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['credentials'] = array_merge(
            $this->getRecord()->credentials ?? [],
            array_filter((array) ($data['credentials'] ?? []), 'filled'),
        );

        return $data;
    }
}
