<?php

namespace Perspikapps\KlickNative\Filament;

use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

/**
 * Reusable columns describing a paired phone.
 */
class NativeDeviceTable
{
    /**
     * @param  string  $prefix  relationship prefix when the table lists another model (e.g. "nativeDevice.")
     * @return list<Column>
     */
    public static function columns(string $prefix = ''): array
    {
        return [
            TextColumn::make($prefix.'name')->label(__('Phone'))->placeholder(__('Unnamed'))->description(fn ($record) => data_get($record, $prefix.'model')),
            TextColumn::make($prefix.'platform')->label(__('Platform'))->badge(),
            TextColumn::make($prefix.'app_version')->label(__('App version'))->toggleable(),
            TextColumn::make($prefix.'last_seen_at')->label(__('Last seen'))->since()->sortable(),
            IconColumn::make($prefix.'revoked_at')->label(__('Active'))->boolean()
                ->getStateUsing(fn ($record) => data_get($record, $prefix.'revoked_at') === null),
        ];
    }
}
