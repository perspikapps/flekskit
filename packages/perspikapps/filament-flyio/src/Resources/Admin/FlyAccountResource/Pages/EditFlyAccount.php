<?php

namespace Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;
use Perspikapps\LaravelFlyio\Actions\SaveFlyAccount;

class EditFlyAccount extends EditRecord
{
    protected static string $resource = FlyAccountResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['api_token'] = null;
        $data['network'] ??= '';

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return (new SaveFlyAccount)->handle($data, account: $record);
    }
}
