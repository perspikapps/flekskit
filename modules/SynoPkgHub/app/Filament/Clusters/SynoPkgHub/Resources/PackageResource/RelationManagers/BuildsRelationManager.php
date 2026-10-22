<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\RelationManagers;

use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Enums\BuildStatus;
use Modules\SynoPkgHub\Models\Build;

/**
 * Relation manager showing every Build for a Package, across all of its
 * versions, with the .spk-extracted metadata, its import Status
 * (pending/ready/failed), and a "Servable" indicator mirroring the exact
 * gate the catalog feed uses (Build::servable). Owners can toggle a
 * build's active flag off directly to pull it from the catalog without
 * re-importing.
 */
class BuildsRelationManager extends RelationManager
{
    /**
     * The relationship name on the owning model.
     */
    protected static string $relationship = 'builds';

    /**
     * The display label for the relation manager.
     */
    protected static ?string $title = 'Builds';

    /**
     * No form — builds are created by the import pipeline, not manually.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Define the table for displaying builds.
     */
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version.version_string')
                    ->label('Version'),

                TextColumn::make('architectures.code')
                    ->label('Architectures')
                    ->badge(),

                TextColumn::make('firmware.firmware_string')
                    ->label('Min. Firmware')
                    ->placeholder('—'),

                TextColumn::make('version.maintainer')
                    ->label('Maintainer')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('version.license')
                    ->label('License')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (Build $record) => match ($record->status) {
                        BuildStatus::Ready => 'success',
                        BuildStatus::Failed => 'danger',
                        BuildStatus::Pending => 'gray',
                    }),

                ToggleColumn::make('active')
                    ->label('Active')
                    ->disabled(fn () => Filament::getTenant()?->user_id !== Auth::id()),

                IconColumn::make('servable')
                    ->label('Servable')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                TextColumn::make('insert_date')
                    ->label('Imported')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('insert_date', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }

    /**
     * Disable create on this relation manager — builds come from imports.
     */
    public function canCreate(): bool
    {
        return false;
    }
}
