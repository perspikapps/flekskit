<?php

namespace Perspikapps\FilamentFlyio\Widgets;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class MachinesTableWidget extends FlyAppTableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('Machines')
            ->records(fn (): array => static::keyBy($this->safely(fn () => $this->client()->listMachines($this->app), []), 'id'))
            ->columns([
                TextColumn::make('id')->fontFamily('mono')->description(fn (array $record) => $record['name'] ?? null),
                TextColumn::make('state')->badge()->color(fn (?string $state) => match ($state) {
                    'started' => 'success',
                    'stopped', 'suspended' => 'gray',
                    'failed', 'destroyed' => 'danger',
                    default => 'warning',
                }),
                TextColumn::make('region'),
                TextColumn::make('image')->label('Image')->state(fn (array $record) => $record['config']['image'] ?? null)->limit(50)->fontFamily('mono'),
                TextColumn::make('updated_at')->label('Updated')->since(),
            ])
            ->recordActions([
                Action::make('logs')
                    ->icon('heroicon-o-command-line')
                    ->modalHeading(fn (array $record) => "Logs of {$record['id']}")
                    ->modalSubmitAction(false)
                    ->modalContent(fn (array $record) => new HtmlString(
                        '<pre class="max-h-96 overflow-auto whitespace-pre-wrap text-xs">'
                        .e($this->safely(fn () => $this->client()->logs($this->app, $record['id']), '') ?: 'No output')
                        .'</pre>'
                    )),
                ActionGroup::make([
                    Action::make('start')->icon('heroicon-o-play')
                        ->visible(fn (array $record) => in_array($record['state'] ?? null, ['stopped', 'suspended'], true))
                        ->action(fn (array $record) => $this->mutate(fn () => $this->client()->startMachine($this->app, $record['id']), 'Machine started')),
                    Action::make('stop')->icon('heroicon-o-stop')->requiresConfirmation()
                        ->visible(fn (array $record) => ($record['state'] ?? null) === 'started')
                        ->action(fn (array $record) => $this->mutate(fn () => $this->client()->stopMachine($this->app, $record['id']), 'Machine stopped')),
                    Action::make('restart')->icon('heroicon-o-arrow-path')->requiresConfirmation()
                        ->visible(fn (array $record) => ($record['state'] ?? null) === 'started')
                        ->action(fn (array $record) => $this->mutate(fn () => $this->client()->restartMachine($this->app, $record['id']), 'Machine restarted')),
                    Action::make('destroy')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                        ->modalDescription('Destroying a machine is permanent.')
                        ->action(fn (array $record) => $this->mutate(fn () => $this->client()->destroyMachine($this->app, $record['id']), 'Machine destroyed')),
                ]),
            ])
            ->emptyStateHeading('No machines');
    }
}
