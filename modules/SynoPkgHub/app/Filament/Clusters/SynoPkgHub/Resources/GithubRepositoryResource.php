<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\CreateGithubRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\EditGithubRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\ListGithubRepositories;
use Modules\SynoPkgHub\Models\GithubRepository;

/**
 * Filament resource for managing GitHub repository declarations per team.
 *
 * Each team can declare one or more GitHub repositories to be tracked by SynoPkgHub.
 * The same repository URL may be declared by multiple teams, but within a single team
 * each URL must be unique.
 */
class GithubRepositoryResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = GithubRepository::class;

    /**
     * The navigation icon for this resource.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket-square';

    /**
     * The navigation label for this resource.
     */
    protected static ?string $navigationLabel = 'GitHub Repositories';

    /**
     * The model label for this resource.
     */
    protected static ?string $modelLabel = 'GitHub Repository';

    /**
     * The cluster this resource belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * Scope this resource to the current team tenant.
     */
    protected static bool $isScopedToTenant = true;

    /**
     * Define the form schema for declaring / editing a GitHub repository.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Repository Details')
                    ->description('Declare a GitHub repository to track its releases automatically.')
                    ->schema([
                        TextInput::make('url')
                            ->label('GitHub Repository URL')
                            ->placeholder('https://github.com/owner/repository')
                            ->url()
                            ->required()
                            ->maxLength(255)
                            ->helperText('The full URL of the GitHub repository (e.g. https://github.com/owner/repo)')
                            ->rules([
                                fn ($record) => Rule::unique('synopkg_github_repositories', 'url')
                                    ->where('team_id', Filament::getTenant()?->id)
                                    ->ignore($record?->id),
                            ]),

                        TextInput::make('name')
                            ->label('Display Name')
                            ->placeholder('My Package')
                            ->maxLength(255)
                            ->nullable()
                            ->helperText('Optional friendly name for this repository'),
                    ]),
            ]);
    }

    /**
     * Scope the query to the current team tenant.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Filament::getTenant()?->id);
    }

    /**
     * Define the table schema for listing declared repositories.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('url')
                    ->label('Repository URL')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => $record->url)
                    ->openUrlInNewTab(),

                TextColumn::make('name')
                    ->label('Display Name')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Declared')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Get the pages available for this resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListGithubRepositories::route('/'),
            'create' => CreateGithubRepository::route('/create'),
            'edit' => EditGithubRepository::route('/{record}/edit'),
        ];
    }
}
