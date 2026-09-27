<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\KlickSplit\Actions\DispatchSync;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Filament\Clusters\KlickSplit;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages\CreateMonorepo;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages\EditMonorepo;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages\ListMonorepos;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\RelationManagers\MappingsRelationManager;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Team monorepos and their directory → repository mappings.
 */
class MonorepoResource extends Resource
{
    protected static ?string $model = Monorepo::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Monorepos';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = KlickSplit::class;

    protected static bool $isScopedToTenant = true;

    protected static ?string $tenantOwnershipRelationshipName = 'team';

    protected static ?string $tenantRelationshipName = 'klicksplitMonorepos';

    /**
     * Repositories reachable through the GitHub Apps visible to the current
     * tenant: the pool monorepos and mapping targets are chosen from.
     */
    public static function visibleRepositoriesQuery(): Builder
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return GithubRepository::query()->whereRaw('1 = 0');
        }

        $targetIds = GithubAppVisibility::query()
            ->where('tenant_id', $tenant->id)
            ->where('enabled', true)
            ->with('githubApp.targets')
            ->get()
            ->pluck('githubApp.targets')
            ->flatten()
            ->pluck('id');

        return GithubRepository::query()
            ->whereHas('installation', fn (Builder $query) => $query->whereIn('target_id', $targetIds))
            ->orderBy('full_name');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Monorepo')
                ->description('A repository whose sub-directories are split to their own repositories.')
                ->schema([
                    Select::make('github_repository_id')
                        ->label('GitHub repository')
                        ->options(fn () => static::visibleRepositoriesQuery()->pluck('full_name', 'id'))
                        ->searchable()
                        ->required()
                        ->disabledOn('edit'),
                    TextInput::make('branch')
                        ->label('Branch')
                        ->default('main')
                        ->required()
                        ->maxLength(255),
                    Toggle::make('auto_split')
                        ->label('Split on push')
                        ->helperText('Split the changed directories when this branch is pushed.')
                        ->default(true),
                    Toggle::make('split_tags')
                        ->label('Split tags')
                        ->helperText('Tag every mapped repository when a tag is pushed.')
                        ->default(true),
                    Toggle::make('auto_merge_back')
                        ->label('Merge back merged pull requests')
                        ->helperText('Open a pull request here when a pull request is merged on a mapped repository.')
                        ->default(true),
                    Toggle::make('enabled')
                        ->default(true),
                ])
                ->columns(['default' => 1, 'md' => 2]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('repository.full_name')
                    ->label('Repository')
                    ->searchable(),
                TextColumn::make('branch')
                    ->badge(),
                TextColumn::make('mappings_count')
                    ->label('Mappings')
                    ->counts('mappings'),
                IconColumn::make('auto_split')
                    ->label('Split on push')
                    ->boolean()
                    ->visibleFrom('md'),
                IconColumn::make('auto_merge_back')
                    ->label('Merge back')
                    ->boolean()
                    ->visibleFrom('md'),
                IconColumn::make('enabled')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('splitAll')
                    ->label('Split all')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->requiresConfirmation()
                    ->action(fn (Monorepo $record) => static::splitAll($record)),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * Queue a split of every enabled split mapping of a monorepo.
     */
    public static function splitAll(Monorepo $monorepo): void
    {
        $mappings = $monorepo->mappings()->where('enabled', true)->get()
            ->filter(fn (Mapping $mapping) => $mapping->direction->splits());

        foreach ($mappings as $mapping) {
            app(DispatchSync::class)->handle($mapping, Direction::Split, Trigger::Manual);
        }

        Notification::make()->title("Queued {$mappings->count()} split run(s)")->success()->send();
    }

    public static function getRelations(): array
    {
        return [
            MappingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMonorepos::route('/'),
            'create' => CreateMonorepo::route('/create'),
            'edit' => EditMonorepo::route('/{record}/edit'),
        ];
    }
}
