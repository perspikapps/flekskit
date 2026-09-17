<?php

/**
 * EntitlementResource
 *
 * @description Read-only support view of the lifetime tiers users hold and the
 *              Paddle transaction that granted each one.
 */

namespace Modules\GitKlue\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Filament\Clusters\GitKlue;
use Modules\GitKlue\Filament\Resources\EntitlementResource\Pages\ListEntitlements;
use Modules\GitKlue\Models\Entitlement;

class EntitlementResource extends Resource
{
    protected static ?string $model = Entitlement::class;

    protected static ?string $cluster = GitKlue::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Entitlements';

    protected static ?string $modelLabel = 'Entitlement';

    protected static ?int $navigationSort = 2;

    /**
     * Entitlements, most recently granted first.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tier')
                    ->label('Tier')
                    ->badge()
                    ->formatStateUsing(fn (Tier $state) => $state->label())
                    ->color(fn (Tier $state) => match ($state) {
                        Tier::Pro => 'warning',
                        Tier::Hobby => 'info',
                        Tier::Free => 'gray',
                    }),

                TextColumn::make('paddle_transaction_id')
                    ->label('Transaction')
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('granted_at')
                    ->label('Granted')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('tier')->options(collect(Tier::cases())->mapWithKeys(
                    fn (Tier $tier) => [$tier->value => $tier->label()]
                )->all()),
            ])
            ->defaultSort('granted_at', 'desc');
    }

    /**
     * Resource pages.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEntitlements::route('/'),
        ];
    }

    /**
     * Entitlements are granted by verified Paddle webhooks, never by hand.
     */
    public static function canCreate(): bool
    {
        return false;
    }
}
