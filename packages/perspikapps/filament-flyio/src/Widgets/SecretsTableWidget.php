<?php

namespace Perspikapps\FilamentFlyio\Widgets;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * App secrets: names only. Values are write-only on Fly.io.
 */
class SecretsTableWidget extends FlyAppTableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('Secrets')
            ->records(fn (): array => static::keyBy($this->safely(fn () => $this->client()->listSecretsDetailed($this->app), []), 'name'))
            ->columns([
                TextColumn::make('name')->fontFamily('mono'),
                TextColumn::make('createdAt')->label('Set')->since()->placeholder('—'),
            ])
            ->headerActions([
                Action::make('setSecret')
                    ->label('Set secret')
                    ->icon('heroicon-o-key')
                    ->schema([
                        TextInput::make('key')->required()->regex('/^[A-Za-z_][A-Za-z0-9_]*$/')->maxLength(128),
                        TextInput::make('value')->required()->password()->revealable(),
                    ])
                    ->action(fn (array $data) => $this->mutate(
                        fn () => $this->client()->setSecrets($this->app, [$data['key'] => $data['value']]),
                        "Secret {$data['key']} set (applies on next machine boot)",
                    )),
            ])
            ->recordActions([
                Action::make('unset')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                    ->action(fn (array $record) => $this->mutate(fn () => $this->client()->unsetSecrets($this->app, [$record['name']]), "Secret {$record['name']} removed")),
            ])
            ->emptyStateHeading('No secrets');
    }
}
