<?php

/**
 * RepoResource
 *
 * @description Read-only support view of the repositories users have connected,
 *              showing which slot was free and which were purchased.
 */

namespace Modules\GitKlue\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\GitKlue\Filament\Clusters\GitKlue;
use Modules\GitKlue\Filament\Resources\RepoResource\Pages\ListRepos;
use Modules\GitKlue\Models\Repo;

class RepoResource extends Resource
{
    protected static ?string $model = Repo::class;

    protected static ?string $cluster = GitKlue::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'Repositories';

    protected static ?string $modelLabel = 'Repository';

    protected static ?string $pluralModelLabel = 'Repositories';

    protected static ?int $navigationSort = 1;

    /**
     * Connected repositories, newest first.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('owner')
                    ->label('Owner')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Repository')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('default_branch')
                    ->label('Default branch')
                    ->toggleable(),

                IconColumn::make('is_first_free')
                    ->label('Free slot')
                    ->boolean(),

                IconColumn::make('paid')
                    ->label('Paid')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Connected')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('paid')->label('Paid'),
                TernaryFilter::make('is_first_free')->label('Free slot'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Resource pages.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListRepos::route('/'),
        ];
    }

    /**
     * GitKlue repositories are created by users connecting their own GitHub
     * accounts; support staff read them rather than author them.
     */
    public static function canCreate(): bool
    {
        return false;
    }
}
