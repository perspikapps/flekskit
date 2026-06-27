<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets;

use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Modules\SynoPkgHub\Models\Download;
use Modules\SynoPkgHub\Models\Package;

/**
 * Table of recent catalog download activity for the current team.
 */
class CatalogDownloadsTableWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $tenant = Filament::getTenant();

        return $table
            ->query(
                Download::query()->whereHas('build.version.package.githubRepository', function (Builder $query) use ($tenant) {
                    $query->where('team_id', $tenant?->id);
                })
            )
            ->columns([
                TextColumn::make('build.version.package.name')
                    ->label('Package')
                    ->searchable(),

                TextColumn::make('build.version.version_string')
                    ->label('Version'),

                TextColumn::make('architecture.code')
                    ->label('Architecture')
                    ->badge(),

                TextColumn::make('firmware_build')
                    ->label('Firmware Build'),

                TextColumn::make('created_at')
                    ->label('Downloaded At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('package_id')
                    ->label('Package')
                    ->options(fn () => Package::query()
                        ->whereHas('githubRepository', fn ($q) => $q->where('team_id', $tenant?->id))
                        ->pluck('name', 'id'))
                    ->query(function (Builder $query, array $data) {
                        return $query->when(
                            $data['value'] ?? null,
                            fn (Builder $q, $packageId) => $q->whereHas('build.version', fn ($vq) => $vq->where('package_id', $packageId))
                        );
                    }),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
