<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Actions\RequestReleaseImport;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Models\Version;

/**
 * Relation manager showing every declared Version (release tag) for a
 * Package, with its pipeline VersionStatus - the piece the BuildsRelationManager
 * can't show on its own, since a Missing or Failed version has no Build row
 * at all. Owners can retry the import for a specific version directly,
 * rather than only ever being able to (re)import whichever tag happens to
 * be latest.
 */
class VersionsRelationManager extends RelationManager
{
    /**
     * The relationship name on the owning model.
     */
    protected static string $relationship = 'versions';

    /**
     * The display label for the relation manager.
     */
    protected static ?string $title = 'Versions';

    /**
     * No form — versions are declared by the import pipeline, not manually.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Define the table for displaying versions.
     */
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('upstream_version')
                    ->label('Release Tag'),

                TextColumn::make('spk_version')
                    ->label('DSM Version')
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (Version $record) => match ($record->status) {
                        VersionStatus::Imported => 'success',
                        VersionStatus::Failed => 'danger',
                        VersionStatus::Missing => 'warning',
                        VersionStatus::Declared => 'gray',
                    }),

                TextColumn::make('builds_count')
                    ->label('Builds')
                    ->counts('builds')
                    ->sortable(),

                TextColumn::make('insert_date')
                    ->label('Declared')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('insert_date', 'desc')
            ->recordActions([
                Action::make('retryImport')
                    ->label('Retry Import')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn (Version $record) => $record->status !== VersionStatus::Imported
                        && Filament::getTenant()?->user_id === Auth::id()
                        && $this->getOwnerRecord()->githubRepository?->team_id === Filament::getTenant()?->id)
                    ->action(function (Version $record) {
                        $repository = $this->getOwnerRecord()->githubRepository;

                        if (! $repository) {
                            Notification::make()
                                ->title('No repository linked to this package')
                                ->danger()
                                ->send();

                            return;
                        }

                        (new RequestReleaseImport)->handle(
                            $repository,
                            $record->version,
                            'manual',
                            bypassWatchGate: true,
                            bypassPrereleaseGate: true,
                        );

                        Notification::make()
                            ->title("Import queued for {$record->upstream_version}")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([]);
    }

    /**
     * Disable create on this relation manager — versions come from imports.
     */
    public function canCreate(): bool
    {
        return false;
    }
}
