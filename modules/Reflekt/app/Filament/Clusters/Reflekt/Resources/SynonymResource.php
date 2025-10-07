<?php

namespace Modules\Reflekt\Filament\Clusters\Reflekt\Resources;

use Modules\Reflekt\Filament\Clusters\Reflekt;
use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\SynonymResource\Pages;
use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\SynonymResource\RelationManagers;
use Modules\Reflekt\Models\Synonym;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SynonymResource extends Resource
{
    protected static ?string $model = Synonym::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $cluster = Reflekt::class;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSynonyms::route('/'),
        ];
    }
}
