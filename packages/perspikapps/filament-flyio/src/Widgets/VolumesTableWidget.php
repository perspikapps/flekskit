<?php

namespace Perspikapps\FilamentFlyio\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VolumesTableWidget extends FlyAppTableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('Volumes')
            ->records(fn (): array => static::keyBy($this->safely(fn () => $this->client()->listVolumes($this->app), []), 'id'))
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('id')->fontFamily('mono'),
                TextColumn::make('size_gb')->label('Size')->suffix(' GB'),
                TextColumn::make('region'),
                TextColumn::make('state')->badge(),
                TextColumn::make('attached_machine_id')->label('Machine')->fontFamily('mono')->placeholder('Detached'),
            ])
            ->emptyStateHeading('No volumes');
    }
}
