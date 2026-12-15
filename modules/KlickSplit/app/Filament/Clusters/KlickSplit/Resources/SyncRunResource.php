<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\KlickSplit\Actions\DispatchSync;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Filament\Clusters\KlickSplit;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\SyncRunResource\Pages\ListSyncRuns;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\SyncRunResource\Pages\ViewSyncRun;
use Modules\KlickSplit\Models\SyncRun;

/**
 * Read-only history of split and merge-back runs, with their git log.
 */
class SyncRunResource extends Resource
{
    protected static ?string $model = SyncRun::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Sync runs';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = KlickSplit::class;

    // Runs have no team column: they are scoped through their monorepo below.
    protected static bool $isScopedToTenant = false;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('mapping.monorepo', fn (Builder $query) => $query->where('team_id', Filament::getTenant()?->id))
            ->with('mapping.monorepo.repository', 'mapping.targetRepository');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('mapping.path')
                    ->label('Directory')
                    ->description(fn (SyncRun $record) => $record->mapping->targetRepository?->full_name),
                TextColumn::make('direction')
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (RunStatus $state) => $state->getColor()),
                TextColumn::make('trigger')
                    ->visibleFrom('md'),
                TextColumn::make('pull_request_url')
                    ->label('Pull request')
                    ->formatStateUsing(fn (?string $state) => $state ? '#'.basename($state) : null)
                    ->url(fn (SyncRun $record) => $record->pull_request_url)
                    ->openUrlInNewTab()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Queued')
                    ->since()
                    ->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(RunStatus::cases())->mapWithKeys(fn (RunStatus $status) => [$status->value => ucfirst($status->value)])),
            ])
            ->recordActions([
                ViewAction::make(),
                static::retryAction(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Run')
                ->schema([
                    TextEntry::make('mapping.monorepo.repository.full_name')->label('Monorepo'),
                    TextEntry::make('mapping.path')->label('Directory'),
                    TextEntry::make('mapping.targetRepository.full_name')->label('Target'),
                    TextEntry::make('direction')->badge(),
                    TextEntry::make('trigger'),
                    TextEntry::make('status')->badge()->color(fn (RunStatus $state) => $state->getColor()),
                    TextEntry::make('source_ref')->placeholder('—'),
                    TextEntry::make('source_sha')->fontFamily('mono')->placeholder('—'),
                    TextEntry::make('result_sha')->fontFamily('mono')->placeholder('—'),
                    TextEntry::make('pull_request_url')->label('Pull request')->url(fn (?string $state) => $state)->openUrlInNewTab()->placeholder('—'),
                    TextEntry::make('started_at')->dateTime()->placeholder('—'),
                    TextEntry::make('finished_at')->dateTime()->placeholder('—'),
                ])
                ->columns(['default' => 1, 'md' => 2]),
            Section::make('Log')
                ->schema([
                    TextEntry::make('log')
                        ->hiddenLabel()
                        ->fontFamily('mono')
                        ->extraAttributes(['class' => 'whitespace-pre-wrap break-all text-xs'])
                        ->placeholder('No output yet.'),
                ]),
        ]);
    }

    /**
     * Queue a new run with the same mapping, direction, trigger and source.
     */
    public static function retryAction(): Action
    {
        return Action::make('retry')
            ->label('Retry')
            ->icon('heroicon-o-arrow-path')
            ->visible(fn (SyncRun $record) => $record->status === RunStatus::Failed)
            ->requiresConfirmation()
            ->action(function (SyncRun $record) {
                app(DispatchSync::class)->handle($record->mapping, $record->direction, $record->trigger, $record->source_ref, $record->source_sha);

                Notification::make()->title('Run queued again')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSyncRuns::route('/'),
            'view' => ViewSyncRun::route('/{record}'),
        ];
    }
}
