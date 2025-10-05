<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Adikt\Filament\Clusters\Adikt;
use Modules\Adikt\Models\Token;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\TokenResource\Pages;

class TokenResource extends Resource
{
    protected static ?string $model = Token::class;

    protected static ?string $cluster = Adikt::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static bool $isScopedToTenant = true;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Application Information')
                    ->schema([
                        Forms\Components\TextInput::make('app_name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('domain')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TagsInput::make('tags')
                            ->suggestions(config('adikt.default_tags', []))
                            ->placeholder('Add tags for ad targeting'),
                    ])->columns(2),
                Forms\Components\Section::make('Token Details')
                    ->schema([
                        Forms\Components\TextInput::make('token')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('tracker_id')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'expired' => 'Expired',
                                'revoked' => 'Revoked',
                            ])
                            ->required()
                            ->default('active'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('app_name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('domain')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tags')
                    ->badge()
                    ->separator(','),
                Tables\Columns\TextColumn::make('token')
                    ->copyable()
                    ->limit(20),
                Tables\Columns\TextColumn::make('tracker_id')
                    ->copyable()
                    ->limit(20)
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'expired',
                        'danger' => 'revoked',
                    ]),
                Tables\Columns\TextColumn::make('impressions_count')
                    ->counts('impressions')
                    ->label('Views'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'expired' => 'Expired',
                        'revoked' => 'Revoked',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('refresh')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->action(function (Token $record) {
                        $action = app(\Modules\Adikt\Actions\RefreshToken::class);
                        $action->handle(['token_id' => $record->id]);
                    }),
                Tables\Actions\Action::make('revoke')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Token $record) {
                        $action = app(\Modules\Adikt\Actions\RevokeToken::class);
                        $action->handle(['token_id' => $record->id]);
                    })
                    ->visible(fn (Token $record) => $record->status === 'active'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTokens::route('/'),
            'create' => Pages\CreateToken::route('/create'),
            'edit' => Pages\EditToken::route('/{record}/edit'),
        ];
    }
}
