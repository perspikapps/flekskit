<?php

namespace Perspikapps\FilamentFlyio\Widgets;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Perspikapps\LaravelFlyio\Client\FlyClient;

class IpAddressesTableWidget extends FlyAppTableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('IP addresses')
            ->records(fn (): array => static::keyBy($this->safely(fn () => $this->client()->listIps($this->app), []), 'address'))
            ->columns([
                TextColumn::make('address')->fontFamily('mono')->copyable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('region')->placeholder('global'),
                TextColumn::make('createdAt')->label('Allocated')->since()->placeholder('—'),
            ])
            ->headerActions([
                Action::make('allocate')
                    ->label('Allocate IP')
                    ->icon('heroicon-o-plus')
                    ->schema([
                        Select::make('type')->options(array_combine(FlyClient::IP_TYPES, FlyClient::IP_TYPES))->default('shared_v4')->required(),
                        TextInput::make('region')->placeholder('global')->maxLength(8),
                    ])
                    ->action(fn (array $data) => $this->mutate(
                        fn () => $this->client()->allocateIp($this->app, $data['type'], $data['region'] ?: null),
                        'IP address allocated',
                    )),
            ])
            ->recordActions([
                Action::make('release')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                    ->modalDescription('Traffic to this address stops immediately.')
                    ->action(fn (array $record) => $this->mutate(fn () => $this->client()->releaseIp($this->app, $record['address']), "{$record['address']} released")),
            ])
            ->emptyStateHeading('No IP addresses');
    }
}
