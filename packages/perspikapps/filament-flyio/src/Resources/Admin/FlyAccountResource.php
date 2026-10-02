<?php

namespace Perspikapps\FilamentFlyio\Resources\Admin;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Perspikapps\FilamentFlyio\Concerns\FlyAccountActions;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\CreateFlyAccount;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\EditFlyAccount;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\ListFlyAccounts;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\ManageFlyApp;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\ManageFlyApps;
use Perspikapps\FilamentFlyio\Resources\Common\FlyAccountResource as CommonFlyAccountResource;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Superadmin view of every Fly.io account, with the infrastructure control
 * panel (apps, machines, secrets, IPs, volumes, certificates). Registered on
 * the admin panel only, which is already restricted to administrators.
 */
class FlyAccountResource extends CommonFlyAccountResource
{
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('owner'))
            ->defaultSort('name')
            ->columns([
                ...static::tableColumns(),
                TextColumn::make('owner')
                    ->label('Owner')
                    ->state(fn (FlyAccount $record) => $record->owner?->getAttribute('name') ?? ($record->isPlatform() ? null : class_basename((string) $record->owner_type).' #'.$record->owner_id))
                    ->placeholder('Platform'),
            ])
            ->filters([
                TernaryFilter::make('owner_type')
                    ->label('Owner')
                    ->nullable()
                    ->trueLabel('Tenant accounts')
                    ->falseLabel('Platform accounts'),
            ])
            ->recordActions([
                Action::make('apps')
                    ->label('Apps')
                    ->icon('heroicon-o-squares-2x2')
                    ->url(fn (FlyAccount $record) => static::getUrl('apps', ['record' => $record])),
                FlyAccountActions::testConnection(),
                EditAction::make(),
                FlyAccountActions::delete(),
            ]);
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlyAccounts::route('/'),
            'create' => CreateFlyAccount::route('/create'),
            'edit' => EditFlyAccount::route('/{record}/edit'),
            'apps' => ManageFlyApps::route('/{record}/apps'),
            'app' => ManageFlyApp::route('/{record}/apps/{app}'),
        ];
    }
}
