<?php

namespace Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;
use Perspikapps\LaravelFlyio\Actions\SaveFlyAccount;

/**
 * Accounts created by superadmins are platform accounts (no owner).
 */
class CreateFlyAccount extends CreateRecord
{
    protected static string $resource = FlyAccountResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return (new SaveFlyAccount)->handle($data);
    }
}
