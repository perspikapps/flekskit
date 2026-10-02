<?php

namespace Perspikapps\FilamentFlyio\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CertificatesTableWidget extends FlyAppTableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('Certificates')
            ->records(fn (): array => static::keyBy($this->safely(fn () => $this->client()->listCertificates($this->app), []), 'hostname'))
            ->columns([
                TextColumn::make('hostname'),
                TextColumn::make('clientStatus')->label('Status')->badge()->color(fn (?string $state) => $state === 'Ready' ? 'success' : 'warning'),
                TextColumn::make('createdAt')->label('Added')->since()->placeholder('—'),
            ])
            ->emptyStateHeading('No custom-domain certificates');
    }
}
