<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Models\ImportLog;

/**
 * Relation manager showing ImportLog entries for the current PackageGitRepository.
 *
 * Displays the import history within the repository's view page.
 * Read-only; no create, edit or delete actions are exposed.
 */
class ImportLogsRelationManager extends RelationManager
{
    /**
     * The relationship name on the owning model.
     */
    protected static string $relationship = 'importLogs';

    /**
     * The display label for the relation manager.
     */
    protected static ?string $title = 'Import History';

    /**
     * No form — this relation manager is read-only.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Define the table for displaying import log entries.
     */
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('release_tag')
                    ->label('Release Tag')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('triggered_by')
                    ->label('Triggered By')
                    ->badge()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Phase')
                    ->badge()
                    ->formatStateUsing(fn (ImportLogType $state) => match ($state) {
                        ImportLogType::SyncRelease => 'Sync Releases',
                        ImportLogType::ImportPackage => 'Import Packages',
                        ImportLogType::Synology => 'Synology Request',
                    })
                    ->color(fn (ImportLogType $state) => match ($state) {
                        ImportLogType::SyncRelease => 'gray',
                        ImportLogType::ImportPackage => 'info',
                        ImportLogType::Synology => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (ImportStatus $state) => match ($state) {
                        ImportStatus::Successful => 'success',
                        ImportStatus::Skipped => 'gray',
                        ImportStatus::Failed => 'danger',
                    })
                    ->sortable(),

                TextColumn::make('packages_found')
                    ->label('Packages Found')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('builds_created')
                    ->label('Builds Created')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('missing_flag')
                    ->label('Missing')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('warning')
                    ->falseColor('success'),

                IconColumn::make('error_message')
                    ->label('Error')
                    ->getStateUsing(fn (ImportLog $record) => ! is_null($record->error_message))
                    ->boolean()
                    ->trueIcon('heroicon-o-x-circle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),

                TextColumn::make('created_at')
                    ->label('Imported At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }

    /**
     * Disable create on this read-only relation manager.
     */
    public function canCreate(): bool
    {
        return false;
    }
}
