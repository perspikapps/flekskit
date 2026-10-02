<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Kontext\Actions\Runtime\CreateDeployment;
use Modules\Kontext\Actions\Runtime\DestroyDeployment;
use Modules\Kontext\Actions\Runtime\FetchDeploymentLogs;
use Modules\Kontext\Actions\Runtime\RollbackDeployment;
use Modules\Kontext\Actions\Runtime\StartDeployment;
use Modules\Kontext\Actions\Runtime\StopDeployment;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Deployment history and lifecycle controls of a container server.
 */
class DeploymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'deployments';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->isContainer();
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('status')->badge()->color(fn (DeploymentStatus $state) => $state->color()),
                IconColumn::make('is_current')->label('Live')->boolean(),
                TextColumn::make('triggered_by')->badge()->color('gray')
                    ->description(fn (Deployment $record) => $record->release_tag),
                TextColumn::make('host.name')->label('Host')->toggleable(),
                TextColumn::make('image_ref')->label('Image')->fontFamily('mono')->limit(40)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('error')->limit(60)->wrap()->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                $this->lifecycleAction('deploy', 'Deploy', 'heroicon-o-rocket-launch',
                    fn () => (new CreateDeployment)->handle($this->getOwnerRecord(), userId: Auth::id())),
            ])
            ->recordActions([
                Action::make('buildLog')
                    ->label('Build log')
                    ->icon('heroicon-o-document-text')
                    ->modalSubmitAction(false)
                    ->schema([TextEntry::make('build_log')->hiddenLabel()->fontFamily('mono')->placeholder('No output')]),
                Action::make('logs')
                    ->label('Logs')
                    ->icon('heroicon-o-command-line')
                    ->visible(fn (Deployment $record) => $record->status->isActive() || $record->status === DeploymentStatus::Stopped)
                    ->modalSubmitAction(false)
                    ->schema(fn (Deployment $record) => [
                        TextEntry::make('runtime_logs')->hiddenLabel()->fontFamily('mono')
                            ->state((new FetchDeploymentLogs)->handle($record))->placeholder('No output'),
                    ]),
                ActionGroup::make([
                    $this->lifecycleAction('stop', 'Stop', 'heroicon-o-stop', fn (Deployment $record) => (new StopDeployment)->handle($record))
                        ->visible(fn (Deployment $record) => $record->status->isActive()),
                    $this->lifecycleAction('start', 'Start', 'heroicon-o-play', fn (Deployment $record) => (new StartDeployment)->handle($record))
                        ->visible(fn (Deployment $record) => in_array($record->status, [DeploymentStatus::Stopped, DeploymentStatus::Unhealthy], true)),
                    $this->lifecycleAction('rollback', 'Redeploy this version', 'heroicon-o-arrow-uturn-left',
                        fn (Deployment $record) => (new RollbackDeployment)->handle($record, Auth::id()))
                        ->visible(fn (Deployment $record) => ! $record->is_current && $record->image_ref !== null),
                    $this->lifecycleAction('destroy', 'Destroy', 'heroicon-o-trash', fn (Deployment $record) => (new DestroyDeployment)->handle($record))
                        ->color('danger')
                        ->visible(fn (Deployment $record) => $record->status !== DeploymentStatus::Destroyed),
                ]),
            ]);
    }

    protected function lifecycleAction(string $name, string $label, string $icon, callable $callback): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->requiresConfirmation()
            ->action(function (?Deployment $record = null) use ($callback, $label) {
                try {
                    $callback($record);
                    Notification::make()->title("{$label}: done")->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title("{$label} failed")->body($e->getMessage())->danger()->send();
                }
            });
    }
}
