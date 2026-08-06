<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\RelationManagers;

use App\Models\Team;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Actions\GrantCatalogAccess;
use Modules\SynoPkgHub\Actions\RevokeCatalogAccess;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * Self-service relation manager letting a repository's owning team share its
 * catalog with other teams, without going through the admin panel. Wraps
 * GrantCatalogAccess / RevokeCatalogAccess rather than persisting the
 * relationship directly, per the module's Action-based business logic rule.
 */
class CatalogGrantsRelationManager extends RelationManager
{
    protected static string $relationship = 'grants';

    protected static ?string $title = 'Shared With';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('granted_team_id')
                ->label('Team')
                ->options(function () {
                    /** @var PackageGitRepository $repository */
                    $repository = $this->getOwnerRecord();

                    return Team::query()
                        ->whereKeyNot($repository->team_id)
                        ->whereNotIn('id', $repository->grants()->where('enabled', true)->pluck('granted_team_id'))
                        ->pluck('name', 'id');
                })
                ->searchable()
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('grantedTeam.name')
                    ->label('Team'),

                IconColumn::make('enabled')
                    ->label('Active')
                    ->boolean(),

                TextColumn::make('grantedBy.name')
                    ->label('Granted By')
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Granted')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data) {
                        /** @var PackageGitRepository $repository */
                        $repository = $this->getOwnerRecord();

                        return (new GrantCatalogAccess)->handle(
                            $repository,
                            (int) $data['granted_team_id'],
                            Auth::id(),
                        );
                    }),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (CatalogGrant $record) => $record->enabled ? 'Revoke' : 'Re-enable')
                    ->icon(fn (CatalogGrant $record) => $record->enabled ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                    ->color(fn (CatalogGrant $record) => $record->enabled ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (CatalogGrant $record) {
                        if ($record->enabled) {
                            (new RevokeCatalogAccess)->handle($record);
                        } else {
                            (new GrantCatalogAccess)->handle($record->repository, $record->granted_team_id, Auth::id());
                        }
                    }),
                DeleteAction::make(),
            ]);
    }
}
