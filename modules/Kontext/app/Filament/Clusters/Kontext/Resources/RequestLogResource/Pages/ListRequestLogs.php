<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\RequestLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\RequestLogResource;
use Modules\Kontext\Filament\Clusters\Kontext\Widgets\RequestsChartWidget;

class ListRequestLogs extends ListRecords
{
    protected static string $resource = RequestLogResource::class;

    protected function getHeaderWidgets(): array
    {
        return [RequestsChartWidget::class];
    }
}
