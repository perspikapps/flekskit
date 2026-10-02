<?php

namespace Modules\Kontext\Filament\Admin\Resources;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Kontext\Actions\Runtime\DestroyDeployment;
use Modules\Kontext\Actions\Runtime\StopDeployment;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Filament\Admin\Resources\DeploymentResource\Pages\ListDeployments;
use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Cross-tenant view of every container deployment, for operators.
 */
class DeploymentResource extends Resource
{
    protected static ?string $model = Deployment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';

    protected static string|\UnitEnum|null $navigationGroup = 'Kontext';

    protected static ?string $navigationLabel = 'Deployments';

    protected static bool $isScopedToTenant = false;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['server.team', 'host']))
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('server.name')->label('Server')->searchable()
                    ->description(fn (Deployment $record) => $record->server?->team?->name),
                TextColumn::make('status')->badge()->color(fn (DeploymentStatus $state) => $state->color()),
                IconColumn::make('is_current')->label('Live')->boolean(),
                TextColumn::make('host.name')->label('Host'),
                TextColumn::make('restart_count')->label('Restarts'),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(DeploymentStatus::options()),
                SelectFilter::make('host_id')->label('Host')->relationship('host', 'name'),
            ])
            ->recordActions([
                Action::make('stop')->icon('heroicon-o-stop')->requiresConfirmation()
                    ->visible(fn (Deployment $record) => $record->status->isActive())
                    ->action(fn (Deployment $record) => static::attempt(fn () => (new StopDeployment)->handle($record))),
                Action::make('destroy')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                    ->visible(fn (Deployment $record) => $record->status !== DeploymentStatus::Destroyed)
                    ->action(fn (Deployment $record) => static::attempt(fn () => (new DestroyDeployment)->handle($record))),
            ])
            ->defaultSort('id', 'desc');
    }

    protected static function attempt(callable $callback): void
    {
        try {
            $callback();
            Notification::make()->title('Done')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('Failed')->body($e->getMessage())->danger()->send();
        }
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListDeployments::route('/')];
    }
}
