<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Kontext\Actions\Gateway\CreateMcpServer as CreateMcpServerAction;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource;

class CreateMcpServer extends CreateRecord
{
    protected static string $resource = McpServerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return (new CreateMcpServerAction)->handle(Filament::getTenant()->getKey(), $data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
