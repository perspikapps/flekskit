<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Actions\RequestReleaseImport;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages\ListPackages;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages\ViewPackage;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\RelationManagers\BuildsRelationManager;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\RelationManagers\VersionsRelationManager;
use Modules\SynoPkgHub\Models\Package;

/**
 * Filament resource for browsing packages imported from GitHub repositories.
 *
 * Packages are scoped to the current team tenant via their github_repository
 * relation so the built-in Filament tenant scoping is not used.
 */
class PackageResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = Package::class;

    /**
     * The navigation icon for this resource.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    /**
     * The navigation label for this resource.
     */
    protected static ?string $navigationLabel = 'Packages';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 3;

    /**
     * The model label for this resource.
     */
    protected static ?string $modelLabel = 'Package';

    /**
     * The cluster this resource belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * Disable automatic tenant scoping (Package has no direct team_id).
     * Scoping is handled via getEloquentQuery().
     */
    protected static bool $isScopedToTenant = false;

    /**
     * Restrict the base query to packages belonging to the current team's repositories.
     */
    public static function getEloquentQuery(): Builder
    {
        $tenant = Filament::getTenant();

        $query = parent::getEloquentQuery();

        if (! $tenant) {
            return $query->whereNull('id');
        }

        return $query->whereHas('githubRepository', function (Builder $q) use ($tenant) {
            $q->visibleForTeam($tenant->id);
        });
    }

    /**
     * Define the form schema for viewing/editing a package.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Package Details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Package Name')
                            ->maxLength(255),

                        TextInput::make('package')
                            ->label('GitHub Path')
                            ->maxLength(255)
                            ->disabled(),

                        TextInput::make('spk_package')
                            ->label('DSM Package ID')
                            ->helperText('Read from the .spk INFO manifest - this is the identity DSM uses to track installs and upgrades. Empty until a build is imported.')
                            ->maxLength(255)
                            ->disabled(),

                        TextInput::make('url')
                            ->label('Repository URL')
                            ->url()
                            ->disabled(),

                        TextInput::make('description')
                            ->label('Description')
                            ->maxLength(1000),
                    ]),
            ]);
    }

    /**
     * Define the table schema for listing packages.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Package')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('versions_max_upstream_version')
                    ->label('Latest Version')
                    ->getStateUsing(fn (Package $record) => $record->versions()->max('upstream_version') ?? '—')
                    ->sortable(false),

                TextColumn::make('versions_count')
                    ->label('Versions')
                    ->counts('versions')
                    ->sortable(),

                TextColumn::make('builds_count')
                    ->label('Builds')
                    ->counts('versions')
                    ->getStateUsing(fn (Package $record) => $record
                        ->versions()
                        ->join('synopkg_builds', 'synopkg_builds.version_id', '=', 'synopkg_versions.id')
                        ->count())
                    ->sortable(false),

                TextColumn::make('githubRepository.url')
                    ->label('Source Repository')
                    ->url(fn (Package $record) => $record->githubRepository?->url)
                    ->openUrlInNewTab()
                    ->placeholder('—'),

                TextColumn::make('shared_by')
                    ->label('Shared By')
                    ->getStateUsing(fn (Package $record) => $record->githubRepository?->team_id !== Filament::getTenant()?->id
                        ? $record->githubRepository?->team?->name
                        : null)
                    ->placeholder('—'),

                TextColumn::make('latest_version_status')
                    ->label('Latest Status')
                    ->badge()
                    // Eloquent's value() still hydrates a (partial) model,
                    // so the `status` cast still applies - this is a
                    // VersionStatus enum instance (or null), not a string.
                    ->getStateUsing(fn (Package $record) => $record->versions()
                        ->orderByDesc('upstream_version')
                        ->value('status'))
                    ->formatStateUsing(fn (?VersionStatus $state) => $state ? ucfirst($state->value) : 'No versions')
                    ->color(fn (?VersionStatus $state) => match ($state) {
                        VersionStatus::Imported => 'success',
                        VersionStatus::Failed => 'danger',
                        VersionStatus::Missing => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('First Imported')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([])
            ->recordActions([
                ViewAction::make(),
                Action::make('triggerImport')
                    ->label('Re-import Latest')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->requiresConfirmation()
                    ->visible(fn (Package $record) => Filament::getTenant()?->user_id === Auth::id()
                        && $record->githubRepository?->team_id === Filament::getTenant()?->id)
                    ->action(function (Package $record) {
                        $repository = $record->githubRepository;

                        if (! $repository) {
                            Notification::make()
                                ->title('No repository linked to this package')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Use upstream_version ordering for semantic release order
                        $latestTag = $record->versions()->orderByDesc('upstream_version')->value('version');

                        if (! $latestTag) {
                            Notification::make()
                                ->title('No version tag found for this package')
                                ->warning()
                                ->send();

                            return;
                        }

                        (new RequestReleaseImport)->handle(
                            $repository,
                            $latestTag,
                            'manual',
                            bypassWatchGate: true,
                            bypassPrereleaseGate: true,
                        );

                        Notification::make()
                            ->title("Import queued for {$record->name} @ {$latestTag}")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Get the relation managers for the Package view page.
     *
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [
            VersionsRelationManager::class,
            BuildsRelationManager::class,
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
            'index' => ListPackages::route('/'),
            'view' => ViewPackage::route('/{record}'),
        ];
    }
}
