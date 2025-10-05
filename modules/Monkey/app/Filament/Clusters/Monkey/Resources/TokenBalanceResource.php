<?php

namespace Modules\Monkey\Filament\Clusters\Monkey\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Monkey\Filament\Clusters\Monkey;
use Modules\Monkey\Models\TokenBalance;

class TokenBalanceResource extends Resource
{
    protected static ?string $model = TokenBalance::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $cluster = Monkey::class;
    protected static ?string $navigationLabel = 'Token Balances';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('balance')
                    ->required()
                    ->numeric()
                    ->disabled(),
                Forms\Components\DateTimePicker::make('last_transaction_at')
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('balance')
                    ->money()
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_transaction_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\Filter::make('has_balance')
                    ->query(fn ($query) => $query->where('balance', '>', 0)),
                Tables\Filters\Filter::make('inactive')
                    ->query(fn ($query) => $query->whereNull('last_transaction_at')
                        ->orWhere('last_transaction_at', '<', now()->subDays(30))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->defaultSort('balance', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => \Modules\Monkey\Filament\Clusters\Monkey\Resources\TokenBalanceResource\Pages\ListTokenBalances::route('/'),
            'view' => \Modules\Monkey\Filament\Clusters\Monkey\Resources\TokenBalanceResource\Pages\ViewTokenBalance::route('/{record}'),
        ];
    }
}
