<?php

namespace Modules\SynoPkgHub\Filament\Admin\Resources;

use App\Models\Team;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource\Pages\CreateCatalogGrant;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource\Pages\EditCatalogGrant;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource\Pages\ListCatalogGrants;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * Admin-panel resource for managing cross-team catalog sharing grants.
 *
 * Modelled on Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource:
 * a simple opt-in grant list plus bulk enable/disable, kept for auditing rather
 * than deleted when revoked.
 */
class CatalogGrantResource extends Resource
{
    protected static ?string $model = CatalogGrant::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationLabel = 'Catalog Grants';

    protected static ?string $modelLabel = 'Catalog Grant';

    protected static string|\UnitEnum|null $navigationGroup = 'SynoPkgHub';

    protected static bool $isScopedToTenant = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('package_git_repository_id')
                ->label('Repository')
                ->options(fn () => PackageGitRepository::with('team')->get()
                    ->mapWithKeys(fn (PackageGitRepository $r) => [$r->id => "{$r->team->name} — ".($r->name ?: $r->url)]))
                ->searchable()
                ->required()
                ->live(),

            Select::make('granted_team_id')
                ->label('Granted Team')
                ->options(fn () => Team::query()->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->helperText('The team that gains read-only access to this catalog.')
                ->rules([
                    fn (callable $get) => Rule::notIn([
                        PackageGitRepository::find($get('package_git_repository_id'))?->team_id,
                    ]),
                ]),

            Hidden::make('granted_by_user_id')->default(fn () => Auth::id()),

            Toggle::make('enabled')
                ->default(true)
                ->helperText('When disabled, the grant record is kept for auditing but access is revoked.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('repository.name')
                    ->label('Repository')
                    ->searchable(),

                TextColumn::make('repository.team.name')
                    ->label('Owning Team'),

                TextColumn::make('grantedTeam.name')
                    ->label('Granted Team')
                    ->searchable(),

                IconColumn::make('enabled')
                    ->boolean(),

                TextColumn::make('grantedBy.name')
                    ->label('Granted By')
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('enableSelected')
                        ->label('Enable selected')
                        ->icon('heroicon-o-eye')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['enabled' => true])),

                    BulkAction::make('disableSelected')
                        ->label('Disable selected')
                        ->icon('heroicon-o-eye-slash')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['enabled' => false])),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCatalogGrants::route('/'),
            'create' => CreateCatalogGrant::route('/create'),
            'edit' => EditCatalogGrant::route('/{record}/edit'),
        ];
    }
}
