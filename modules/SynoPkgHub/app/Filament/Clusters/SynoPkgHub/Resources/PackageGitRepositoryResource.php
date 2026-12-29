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
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\SynoPkgHub\Actions\SyncRepositoryReleases;
use Modules\SynoPkgHub\Actions\ToggleRepositoryWatch;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\CreatePackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\EditPackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\ListPackageGitRepositories;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\ViewPackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\RelationManagers\CatalogGrantsRelationManager;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\RelationManagers\ImportLogsRelationManager;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;

/**
 * Filament resource for managing Git repository declarations per team.
 *
 * Each team can declare one or more GitHub repositories to be tracked by SynoPkgHub,
 * selected from the repositories made available through the team's GitHub App
 * connections (see the "Connections" page from the filament-github-app package).
 * The same GitHub App repository may be declared by multiple teams, but within a
 * single team it must be unique.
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
     * GitHub App repositories connected through a target visible to the
     * current tenant, i.e. the pool a team may declare a PackageGitRepository from.
     */
    public static function visibleGithubRepositoriesQuery(): Builder
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return GithubAppRepository::query()->whereRaw('1 = 0');
        }

        // Mirrors GithubConnectionsPage::mount() exactly: every target of every
        // GithubApp visible to this tenant, regardless of which user performed
        // the OAuth authorisation. GithubTarget::scopeVisibleForTenant() also
        // requires the authorising user to belong to the tenant for user-type
        // targets, which is stricter than what the Connections page actually
        // grants access on - using it here made repositories the user can
        // already see on that page invisible in this select.
        $targetIds = GithubAppVisibility::query()
            ->where('tenant_id', $tenant->id)
            ->where('enabled', true)
            ->with('githubApp.targets')
            ->get()
            ->pluck('githubApp.targets')
            ->flatten()
            ->pluck('id');

        return GithubAppRepository::query()
            ->whereHas('installation', fn (Builder $q) => $q->whereIn('target_id', $targetIds))
            ->orderBy('full_name');
    }

    /**
     * The shared field schema for declaring / editing a Git repository.
     *
     * @return array<Component>
     */
    public static function repositoryFields(): array
    {
        return [
            Select::make('github_repository_id')
                ->label('GitHub Repository')
                ->options(fn () => static::visibleGithubRepositoriesQuery()->pluck('full_name', 'id'))
                ->searchable()
                ->required()
                ->live()
                ->helperText('Select a repository connected through GitHub Connections.')
                ->afterStateUpdated(function ($state, Set $set) {
                    if ($state && $repo = GithubAppRepository::find($state)) {
                        $set('name', $repo->name ?? $repo->full_name);
                    }
                })
                ->rules([
                    fn ($record) => Rule::unique('synopkg_github_repositories', 'github_repository_id')
                        ->where('team_id', Filament::getTenant()?->id)
                        ->ignore($record?->id),
                ]),

            TextInput::make('name')
                ->label('Display Name')
                ->maxLength(255)
                ->nullable()
                ->helperText('Optional friendly name; auto-filled from the repository selection.'),

            Toggle::make('watch_enabled')
                ->label('Automated watch (webhook)')
                ->helperText('When enabled, new GitHub releases are imported automatically.')
                ->default(true),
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

                IconColumn::make('watch_enabled')
                    ->label('Watch')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('import_logs_count')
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
                Action::make('toggleWatch')
                    ->label(fn (PackageGitRepository $record) => $record->watch_enabled ? 'Pause Watch' : 'Resume Watch')
                    ->icon(fn (PackageGitRepository $record) => $record->watch_enabled ? 'heroicon-o-pause' : 'heroicon-o-play')
                    ->visible(fn () => Filament::getTenant()?->user_id === Auth::id())
                    ->action(fn (PackageGitRepository $record) => (new ToggleRepositoryWatch)
                        ->handle($record, ! $record->watch_enabled)),
                Action::make('syncNow')
                    ->label('Sync Releases')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn () => Filament::getTenant()?->user_id === Auth::id())
                    ->action(function (PackageGitRepository $record) {
                        static::syncRepositoryReleases($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Trigger an on-demand release sync for the given repository, translating
     * the SyncRepositoryReleases Action's result/failure into a Notification.
     */
    public static function syncRepositoryReleases(PackageGitRepository $record): void
    {
        try {
            $result = (new SyncRepositoryReleases)->handle($record, 'manual');
        } catch (GithubFetchException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        if ($result['queued'] === 0) {
            Notification::make()->title("All releases are already up to date ({$result['skipped']} skipped)")->info()->send();

            return;
        }

        Notification::make()->title("Found {$result['queued']} new release(s), queued for import ({$result['skipped']} already known)")->success()->send();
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
            CatalogGrantsRelationManager::class,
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
