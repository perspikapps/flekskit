<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource;
use Modules\Kontext\Filament\Clusters\Kontext\Widgets\UsageOverviewWidget;

class ListMcpServers extends ListRecords
{
    protected static string $resource = McpServerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected function getHeaderWidgets(): array
    {
        return [UsageOverviewWidget::class];
    }
}
