<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\SynoPkgHub\Enums\TriggeredBy;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\ImportLogResource\Pages\ListImportLogs;
use Modules\SynoPkgHub\Models\ImportLog;

/**
 * Read-only Filament resource for browsing import log entries.
 *
 * Scoped to the current team tenant via the team_id column.
 *
 * @package Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources
 */
class ImportLogResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = ImportLog::class;

    /**
     * The navigation icon for this resource.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    /**
     * The navigation label for this resource.
     */
    protected static ?string $navigationLabel = 'Import Logs';

    /**
     * The model label for this resource.
     */
    protected static ?string $modelLabel = 'Import Log';

    /**
     * The cluster this resource belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * Scope the resource to the current team tenant.
     */
    protected static bool $isScopedToTenant = true;

    /**
     * The tenant ownership column for automatic scoping.
     */
    protected static ?string $tenantOwnershipRelationshipName = 'team';

    /**
     * No form — this resource is read-only.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Define the table schema for listing import logs.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('githubRepository.url')
                    ->label('Repository')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('release_tag')
                    ->label('Release Tag')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('triggered_by')
                    ->label('Triggered By')
                    ->badge()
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
            ->filters([
                SelectFilter::make('github_repository_id')
                    ->label('Repository')
                    ->relationship('githubRepository', 'url')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('triggered_by')
                    ->label('Triggered By')
                    ->options(
                        collect(TriggeredBy::cases())
                            ->mapWithKeys(fn (TriggeredBy $case) => [$case->value => ucfirst($case->value)])
                            ->toArray()
                    ),

                Filter::make('missing_only')
                    ->label('Missing builds only')
                    ->query(fn (Builder $query) => $query->where('missing_flag', true))
                    ->toggle(),

                Filter::make('errors_only')
                    ->label('Errors only')
                    ->query(fn (Builder $query) => $query->whereNotNull('error_message'))
                    ->toggle(),

                Filter::make('created_at')
                    ->label('Date range')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('From'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['from'], fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    /**
     * Get the pages available for this resource.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListImportLogs::route('/'),
        ];
    }

    /**
     * Disable create, edit and delete on this read-only resource.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Disable editing individual records.
     */
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    /**
     * Disable deletion of individual records.
     */
    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }
}
