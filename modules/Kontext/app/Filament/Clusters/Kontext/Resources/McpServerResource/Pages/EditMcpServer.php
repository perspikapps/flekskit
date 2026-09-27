<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Kontext\Actions\Runtime\DestroyServerRuntime;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource;

class EditMcpServer extends EditRecord
{
    protected static string $resource = McpServerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->before(fn () => (new DestroyServerRuntime)->handle($this->getRecord())),
        ];
    }
}
