<?php

namespace Modules\Monkey\Filament\Clusters\Monkey\Resources\InvoiceResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Monkey\Filament\Clusters\Monkey\Resources\InvoiceResource;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;
}
