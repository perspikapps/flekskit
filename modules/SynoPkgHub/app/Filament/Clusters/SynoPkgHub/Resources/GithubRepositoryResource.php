<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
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
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\CreateGithubRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\EditGithubRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\ListGithubRepositories;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\Pages\ViewGithubRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\GithubRepositoryResource\RelationManagers\ImportLogsRelationManager;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\GithubRepository;
use Modules\SynoPkgHub\Models\Version;

/**
 * Filament resource for managing GitHub repository declarations per team.
 *
 * Each team can declare one or more GitHub repositories to be tracked by SynoPkgHub.
 * The same repository URL may be declared by multiple teams, but within a single team
 * each URL must be unique.
 *
 * @package Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources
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
                                    ->where('team_id', Filament::getTenant()->id)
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
                    ->getStateUsing(fn (GithubRepository $record) => $record->importLogs()->latest()->value('created_at'))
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
                    ->action(function (GithubRepository $record) {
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
    public static function dispatchSyncJobs(GithubRepository $record): void
    {
        // Derive owner/repo from the URL safely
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

        // Collect tags that have already been imported for this team's packages (limited to 1000)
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
     * Get the relation managers for the GithubRepository view page.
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
            'index' => ListGithubRepositories::route('/'),
            'create' => CreateGithubRepository::route('/create'),
            'view' => ViewGithubRepository::route('/{record}'),
            'edit' => EditGithubRepository::route('/{record}/edit'),
        ];
    }
}

