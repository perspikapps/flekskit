<?php

namespace Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Live list of the apps of one Fly.io organisation.
 *
 * @property FlyAccount $record
 */
class ManageFlyApps extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = FlyAccountResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return "Apps of {$this->record->name}";
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (): array {
                try {
                    return collect($this->record->client()->listApps())->keyBy('name')->all();
                } catch (FlyException $e) {
                    Notification::make()->title('Fly.io request failed')->body($e->getMessage())->danger()->send();

                    return [];
                }
            })
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('status')->badge()->placeholder('—'),
                TextColumn::make('machine_count')->label('Machines')->placeholder('—'),
                TextColumn::make('network')->placeholder('default'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Manage')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->url(fn (array $record) => FlyAccountResource::getUrl('app', ['record' => $this->record, 'app' => $record['name']])),
                Action::make('deleteApp')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Deletes the app with all its machines, volumes and IPs. This cannot be undone.')
                    ->action(function (array $record) {
                        try {
                            $this->record->client()->deleteApp($record['name']);
                            Notification::make()->title("{$record['name']} deleted")->success()->send();
                        } catch (FlyException $e) {
                            Notification::make()->title('Fly.io request failed')->body($e->getMessage())->danger()->send();
                        }

                        $this->resetTable();
                    }),
            ])
            ->emptyStateHeading('No apps in this organisation');
    }
}
