<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\CreatePackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\EditPackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\ListPackageGitRepositories;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\ViewPackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\RelationManagers\ImportLogsRelationManager;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;

/**
 * Filament resource for managing Git repository declarations per team.
 *
 * Each team can declare one or more GitHub repositories to be tracked by SynoPkgHub.
 * The same repository URL may be declared by multiple teams, but within a single team
 * each URL must be unique.
 */
class PackageGitRepositoryResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = PackageGitRepository::class;

    /**
     * The navigation icon for this resource.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket-square';

    /**
     * The navigation label for this resource.
     */
    protected static ?string $navigationLabel = 'Git Repositories';

    /**
     * The model label for this resource.
     */
    protected static ?string $modelLabel = 'Git Repository';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 1;

    /**
     * The cluster this resource belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * Scope this resource to the current team tenant.
     */
    protected static bool $isScopedToTenant = true;

    /**
     * The shared field schema for declaring / editing a Git repository, reused by both
     * the standalone create/edit form and the inline importAction() below.
     *
     * @return array<\Filament\Schemas\Components\Component>
     */
    protected static function repositoryFields(): array
    {
        return [
            Select::make('url')
                ->label('GitHub Repository')
                ->options(fn () => GithubAppRepository::orderBy('full_name')
                    ->pluck('full_name', 'url')
                    ->toArray())
                ->searchable()
                ->required()
                ->helperText('Select a repository available through the GitHub App integration.')
                ->afterStateUpdated(function ($state, callable $set) {
                    if ($state) {
                        $repo = GithubAppRepository::where('url', $state)->first();
                        if ($repo) {
                            $set('name', $repo->name ?? $repo->full_name);
                        }
                    }
                })
                ->live()
                ->rules([
                    fn ($record) => Rule::unique('synopkg_github_repositories', 'url')
                        ->where('team_id', Filament::getTenant()->id)
                        ->ignore($record?->id),
                ]),

            TextInput::make('name')
                ->label('Display Name')
                ->maxLength(255)
                ->nullable()
                ->helperText('Optional friendly name; auto-filled from the repository selection.'),
        ];
    }

    /**
     * Define the form schema for declaring / editing a Git repository.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Repository Details')
                    ->description('Declare a GitHub repository to track its releases automatically.')
                    ->schema(static::repositoryFields()),
            ]);
    }

    /**
     * A standalone, modal-based version of the create form used to import a
     * repository inline (e.g. from the SynoPkgHub workflow wizard) without
     * navigating away to the dedicated create page.
     */
    public static function importAction(): Action
    {
        return Action::make('import')
            ->label('Import Repository')
            ->icon('heroicon-o-plus')
            ->schema(static::repositoryFields())
            ->action(function (array $data) {
                static::getModel()::create([
                    ...$data,
                    'team_id' => Filament::getTenant()->id,
                ]);

                Notification::make()
                    ->title('Repository imported')
                    ->success()
                    ->send();
            });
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

                TextColumn::make('importLogs_count')
                    ->label('Imports')
                    ->counts('importLogs')
                    ->sortable(),

                TextColumn::make('last_import_at')
                    ->label('Last Import')
                    ->getStateUsing(fn (PackageGitRepository $record) => $record->importLogs()->latest()->value('created_at'))
                    ->dateTime()
                    ->placeholder('Never'),

                TextColumn::make('created_at')
                    ->label('Declared')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                Action::make('syncNow')
                    ->label('Sync Now')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn () => Filament::getTenant()?->user_id === Auth::id())
                    ->action(function (PackageGitRepository $record) {
                        static::dispatchSyncJobs($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Fetch all release tags for the given repository from GitHub, determine which
     * tags have not yet been imported for the current tenant, and dispatch
     * ImportPackageJob for each missing tag.
     */
    public static function dispatchSyncJobs(PackageGitRepository $record): void
    {
        $parsed = parse_url($record->url);
        $path = ltrim($parsed['path'] ?? '', '/');

        if (! $path) {
            Notification::make()
                ->title('Invalid repository URL')
                ->danger()
                ->send();

            return;
        }

        $response = Http::withHeaders(['Accept' => 'application/vnd.github+json'])
            ->get("https://api.github.com/repos/{$path}/releases");

        if ($response->failed()) {
            Notification::make()
                ->title('Failed to fetch releases from GitHub')
                ->danger()
                ->send();

            return;
        }

        $remoteTags = collect($response->json())
            ->pluck('tag_name')
            ->filter()
            ->values();

        $importedTags = Version::whereHas('package', function ($q) use ($record) {
            $q->where('github_repository_id', $record->id);
        })->limit(1000)->pluck('version')->unique()->values();

        $missingTags = $remoteTags->diff($importedTags)->values();

        if ($missingTags->isEmpty()) {
            Notification::make()
                ->title('All releases are already up to date')
                ->info()
                ->send();

            return;
        }

        foreach ($missingTags as $tag) {
            ImportPackageJob::dispatch($record->team_id, $tag, $record->url, 'manual');
        }

        Notification::make()
            ->title("Queued {$missingTags->count()} import job(s)")
            ->success()
            ->send();
    }

    /**
     * Get the relation managers for the PackageGitRepository view page.
     *
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [
            ImportLogsRelationManager::class,
        ];
    }

    /**
     * Get the pages available for this resource.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPackageGitRepositories::route('/'),
            'create' => CreatePackageGitRepository::route('/create'),
            'view' => ViewPackageGitRepository::route('/{record}'),
            'edit' => EditPackageGitRepository::route('/{record}/edit'),
        ];
    }
}
